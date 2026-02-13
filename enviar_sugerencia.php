<?php
// enviar_sugerencia.php

// =====================
// CONFIG (EDITAR AQUÍ)
// =====================

// 1) DESTINO (a dónde llegan las sugerencias)
$DESTINO = "sinostroza@pjud.cl";

// 2) ASUNTO
$ASUNTO = "Nueva sugerencia - Intranet JFVA";

// 3) MODO DE ENVÍO
//    - "smtp"  : recomendado (Office365/Exchange/SMTP con usuario/clave)
//    - "relay" : relay interno sin auth (si TI lo permite por IP)
$MODO = "smtp";

// 4) CONFIG SMTP (si $MODO = "smtp")
//    Office365 típico:
//      HOST: smtp.office365.com
//      PORT: 587
//      ENCRYPTION: tls
$SMTP_HOST = "smtp.mail.pjud";
$SMTP_PORT = 587;
$SMTP_ENCRYPTION = "tls"; // "tls" (STARTTLS) o "ssl" (SMTPS 465)
$SMTP_USER = "sinostroza@pjud.cl";
$SMTP_PASS = "Yenowezey%01";

// 5) CONFIG RELAY (si $MODO = "relay")
$RELAY_HOST = "relay.pjud.cl"; // <-- si TI te da uno, cámbialo
$RELAY_PORT = 25;

// 6) FROM (quién envía)
//    Importante: si usas SMTP autenticado, normalmente debe ser el mismo usuario ($SMTP_USER)
$FROM_EMAIL = $SMTP_USER;
$FROM_NAME  = "Intranet JFVA";

// 7) Debug (0 = no, 2 = ver detalle SMTP en pantalla)
$SMTP_DEBUG = 0;


// =====================
// NO TOCAR DESDE AQUÍ
// =====================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Método no permitido.");
}

$nombre     = trim($_POST["nombre"] ?? "");
$apellido   = trim($_POST["apellido"] ?? "");
$email      = trim($_POST["email"] ?? "");
$sugerencia = trim($_POST["sugerencia"] ?? "");

// Validación básica
if ($nombre === "" || $apellido === "" || $email === "" || $sugerencia === "") {
    http_response_code(400);
    exit("Faltan campos obligatorios.");
}

// Restringir a dominio PJUD
if (!preg_match('/@pjud\.cl$/i', $email)) {
    http_response_code(400);
    exit("El correo debe ser @pjud.cl");
}

$ip = $_SERVER["REMOTE_ADDR"] ?? "N/A";
$ua = $_SERVER["HTTP_USER_AGENT"] ?? "N/A";
$fecha = date("Y-m-d H:i:s");

$mensaje = "Nueva sugerencia recibida:\n\n"
         . "Nombre: {$nombre} {$apellido}\n"
         . "Email: {$email}\n"
         . "Fecha: {$fecha}\n"
         . "IP: {$ip}\n"
         . "User-Agent: {$ua}\n\n"
         . "Sugerencia:\n{$sugerencia}\n";


// =============
// ENVÍO SMTP (PHPMailer)
// =============
if ($MODO === "smtp") {

    // Requiere PHPMailer en:
    // D:\xampp\htdocs\PHPMailer\src\Exception.php
    // D:\xampp\htdocs\PHPMailer\src\PHPMailer.php
    // D:\xampp\htdocs\PHPMailer\src\SMTP.php

    require __DIR__ . "/PHPMailer/src/Exception.php";
    require __DIR__ . "/PHPMailer/src/PHPMailer.php";
    require __DIR__ . "/PHPMailer/src/SMTP.php";

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        if ($SMTP_DEBUG > 0) {
            $mail->SMTPDebug = $SMTP_DEBUG;
            $mail->Debugoutput = "html";
        }

        $mail->isSMTP();
        $mail->Host = $SMTP_HOST;
        $mail->Port = (int)$SMTP_PORT;

        $mail->SMTPAuth = true;
        $mail->Username = $SMTP_USER;
        $mail->Password = $SMTP_PASS;

        if ($SMTP_ENCRYPTION === "ssl") {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS; // 465
        } else {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // 587
        }

        // From (mejor que sea la cuenta autenticada)
        $mail->setFrom($FROM_EMAIL, $FROM_NAME);

        // Destino
        $mail->addAddress($DESTINO);

        // Reply-To: que al responder vaya al funcionario que sugirió
        $mail->addReplyTo($email, $nombre . " " . $apellido);

        $mail->Subject = $ASUNTO;
        $mail->Body    = $mensaje;

        $mail->send();

        header("Location: index.html?enviado=1");
        exit;

    } catch (Exception $e) {
        http_response_code(500);
        exit("Error enviando correo: " . $mail->ErrorInfo);
    }
}


// =============
// ENVÍO RELAY (mail() usando SMTP del php.ini)
// =============
if ($MODO === "relay") {

    // Para usar esto, TI debe permitir relay desde tu servidor (por IP),
    // y debes configurar php.ini para apuntar al relay.
    //
    // En php.ini:
    // [mail function]
    // SMTP = relay.pjud.cl
    // smtp_port = 25
    // sendmail_from = no-reply@pjud.cl

    $headers  = "From: {$FROM_NAME} <{$FROM_EMAIL}>\r\n";
    $headers .= "Reply-To: {$email}\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $ok = mail($DESTINO, $ASUNTO, $mensaje, $headers);

    if ($ok) {
        header("Location: index.html?enviado=1");
        exit;
    } else {
        http_response_code(500);
        exit("ERROR: mail() falló. Falta configurar SMTP/relay en php.ini o usar modo smtp con PHPMailer.");
    }
}

http_response_code(500);
exit("Configuración inválida: MODO debe ser 'smtp' o 'relay'.");
