import json
from flask import Flask, request, jsonify, render_template
import os
import re
from bot import show_usdt
import sys
import io
import time
from decimal import Decimal
import tools
import bot

app = Flask(__name__)

@app.route('/')
def home():
    gallery_dir = os.path.join(app.static_folder, 'img', 'galeria')
    allowed_exts = {'.jpg', '.jpeg', '.png', '.webp'}
    images = []
    try:
        def extract_number(text: str) -> int:
            match = re.search(r'(\d+)', text)
            return int(match.group(1)) if match else 10**9

        valid_files = [f for f in os.listdir(gallery_dir) if os.path.splitext(f)[1].lower() in allowed_exts and not f.startswith('.')]
        for filename in sorted(valid_files, key=lambda f: (extract_number(f), f.lower())):
            name, ext = os.path.splitext(filename)
            images.append(f'img/galeria/{filename}')
    except FileNotFoundError:
        images = []
    return render_template('index.html', gallery_images=images)

@app.route('/links')
def links():
    return render_template('links.html')

@app.route('/api/v1/balance', methods=['POST'])
def get_balance():
    return jsonify({"result": show_usdt()})


@app.route('/api/v1/price', methods=['POST'])
def get_price():
    data = request.get_json()
    symbol = data.get('symbol')

    print(symbol)

    return jsonify({"result": bot.get_price(symbol)})


@app.route('/api/v1/sell', methods=['POST'])
def sell_all():
    try:
        data = request.get_json()
        symbol = data.get('symbol')
        bot.cancel_oco(symbol)

        return jsonify({"result": 'ok' })
    except Exception as e:
        return jsonify({"result": "error" })
    

@app.route('/api/v1/buy', methods=['POST'])
def buy():
    data = request.get_json()
    
    if data is None:
        raw_data = request.get_data(as_text=True)
        print(f"DEBUG: Datos raw como string: {raw_data}")
        import json
        data = json.loads(raw_data)
    elif isinstance(data, str):
        print(f"DEBUG: Data es string, parseando: {data}")
        import json
        data = json.loads(data)

    usdt_quantity = data.get('usdt_quantity')

    if not data.get('symbol') or data.get('usdt_quantity') is None:
        return jsonify({
            "error": "Missing symbol or usdt_quantity"
        }), 400

    if not data.get('sl') or not data.get('tp'):
        return jsonify({
            "error": "Missing stop loss (sl) or take profit (tp)"
        }), 400

    try:
        formatted_data = tools.format_number(data)
        
        symbol = formatted_data.get('symbol')
        usdt_quantity = Decimal(formatted_data.get('usdt_quantity'))
        tp = Decimal(formatted_data.get('tp'))
        sl = Decimal(formatted_data.get('sl'))
        ep = Decimal(formatted_data.get('ep'))

        print(f"Symbol: {symbol}")
        print(f"USDT Quantity: {usdt_quantity}")
        print(f"Stop Loss: {sl}")
        print(f"Take Profit: {tp}")
        print(f"Entry Price: {ep}")

        print("Ejecutando orden de compra...")
        buy_order = bot.buy(symbol, usdt_quantity)
        print(f"Compra exitosa: {buy_order}")

        if buy_order is not None:
            # Mostrar a cuánto se compró (precio de ejecución)
            executed_price = None
            if buy_order and 'fills' in buy_order and buy_order['fills']:
                executed_price = buy_order['fills'][0].get('price')
            print(f"Compra exitosa, precio de ejecución: {executed_price}")
            
            time.sleep(2)
            
            # Ejecutar la orden OCO
            print("Ejecutando orden OCO...")
            sell_order = bot.sell_order_oco(symbol, tp, sl)
            
            return jsonify({
                "result": "Buy order and OCO processed successfully",
                "buy_order": buy_order,
                "oco_order": sell_order,
                "formatted_data": formatted_data
            })
        else:
            return jsonify({"error": "Buy order failed"}), 500
        
    except Exception as e:
        print(f"Error: {str(e)}")
        return jsonify({"error": str(e)}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', debug=True, port=6978)
