<?php

date_default_timezone_set("America/Lima");
//require_once (dirname(dirname(dirname(__FILE__))).'/Classes/class.phpmailer.php');
include_once __DIR__ . '/PHPMailer/class.phpmailer.php';
require_once __DIR__ . '/../modelo/9box/ParametroSistema.php';

class EmailEnvioUtil
{

    //Variables para el envio SMTP
    // private $host_s = "smtp.gmail.com";
    // private $user_s = "er.cajachica@migivagroup.com";
    // private $pass_s = "novwgcukzdpukgbm";
    // private $cert_s = "tls";
    // private $port_s = 587;
    // private $from = "notificaciones@zeus.com";
    // private $fromN = "ZEUS";include_once __DIR__ . '/PHPMailer/class.phpmailer.php';


    // private $host_s = "email-smtp.us-east-2.amazonaws.com";
    // private $user_s = "AKIAQJZZ7NDROD7TDU4N";
    // private $pass_s = "BO4JkRNB1Lu3HS+B+MMp4rtJJbEv8s74R9YBXg5Lsi0x";
    // private $cert_s = "tls";
    // private $port_s = 587;
    // private $from = "workflow@zeusol.com.pe";
    // private $fromN = "ZEUS";


      private $host_s = "email-smtp.us-east-2.amazonaws.com";
    private $user_s = "AKIAQJZZ7NDRBA6AKP62";
    private $pass_s = "BEl+DfQbb3PjpRMq5yMXntfsnkVivd+6ZzGnXEd3yEGX";
    private $cert_s = "tls";
    private $port_s = 587;
  private $from = "workflow@zeusol.com.pe";
    private $fromN = "Evaluación de Desempeño";

    /** Parametros de los correos ya leidos (CORREO_DESVIAR_A, CORREO_COPIA). */
    private static $parametros = array();


    public function envio($to, $cc, $bcc, $subject, $body, $attachString = NULL, $attachFilename = NULL, $arrayArchivos = NULL)
    {
        // Sin copia oculta (como siempre)
        $bcc = null;
        // Ambiente de pruebas (CORREO_DESVIAR_A) y copia a todos los correos (CORREO_COPIA), en parametro_sistema
        $destinatarios = $this->destinatariosConfigurados($to, $cc, $body);
        if (isset($destinatarios['error'])) {
            return array("status" => 0, "mensaje" => $destinatarios['error']);
        }
        list($to, $cc, $body) = $destinatarios;
        // Modo prueba: solo cuando las pruebas por consola definen la variable de entorno (el servidor web no la tiene).
        // El correo se guarda como archivo en esa carpeta en lugar de enviarse.
        $carpetaPrueba = getenv('OLYMPIC9BOX_CORREOS_PRUEBA');
        if ($carpetaPrueba) {
            return $this->guardarCorreoPrueba($carpetaPrueba, $to, $cc, $subject, $body);
        }
        $mail = new PHPMailer;
        $mail->isSMTP();
        $mail->CharSet = 'UTF-8';
        $mail->Host = $this->host_s;
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = $this->cert_s;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verificar_peer' => false,
                'verificar_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        $mail->Port = $this->port_s;

        $mail->Username = $this->user_s;
        $mail->Password = $this->pass_s;
        $mail->From = $this->from;
        $mail->FromName = $this->fromN;
        $prefix = "";

        // Destinatarios: texto "a;b" o arreglo; sin vacios ni repetidos. CC y BCC son opcionales (null o vacio)
        $to = $this->listaCorreos($to);
        if (empty($to)) {
            return array("status" => 0, "mensaje" => "No se especifico correctamente el to");
        }
        foreach ($to as $correo) {
            $mail->AddAddress($correo);
        }
        foreach ($this->listaCorreos($cc) as $correo) {
            $mail->AddCC($correo);
        }
        foreach ($this->listaCorreos($bcc) as $correo) {
            $mail->AddBCC($correo);
        }
        $mail->WordWrap = 90;

        if (!empty($attachString)) {
            $mail->AddAttachment($attachString, $attachFilename);
        }

        if (!is_null($arrayArchivos) && is_array($arrayArchivos)) {
            foreach ($arrayArchivos as $indexArc => $itemArc) {
                $mail->AddAttachment($itemArc['url'], $itemArc['nombre']);
            }
        }

        $mail->IsHTML(true);

        $mail->Subject = $prefix . $subject;
        $mail->Body = $body;
        if (!$mail->Send()) {
            return array("status" => 0, "mensaje" => $mail->ErrorInfo);
        } else {
            return array("status" => 1);
        }
    }

    /** Correos de una lista ("a;b" o arreglo), sin vacios ni repetidos (sin distinguir mayusculas). */
    private function listaCorreos($valor)
    {
        $correos = array();
        foreach (is_array($valor) ? $valor : explode(';', (string) $valor) as $correo) {
            $correo = trim((string) $correo);
            if ($correo !== '') {
                $correos[strtolower($correo)] = $correo;
            }
        }
        return array_values($correos);
    }

    /**
     * Destinatarios segun parametro_sistema. CORREO_DESVIAR_A (ambiente de pruebas, QAS): el correo va solo a esos
     * correos, sin copia a los destinatarios reales, y empieza con una banda que indica a quienes iba; vacio = a sus
     * destinatarios (produccion). CORREO_COPIA: se agrega en copia a todos los correos.
     * Si CORREO_DESVIAR_A no existe (falta la parte 55 del script) no se envia: sin ese dato no se sabe si es un ambiente
     * de pruebas, y el correo no debe llegar a los colaboradores por error (queda pendiente en la cola).
     * Devuelve [to, cc, body] o ['error' => mensaje].
     */
    private function destinatariosConfigurados($to, $cc, $body)
    {
        $desvio = self::parametroCorreo(ParametroSistema::CORREO_DESVIAR_A);
        if ($desvio === null) {
            return ['error' => 'Falta el parámetro CORREO_DESVIAR_A (parte 55 del script 20261013_olympic_9box_2026.sql): no se envía el correo.'];
        }
        $desvio = $this->listaCorreos($desvio);
        if (!empty($desvio)) {
            $body = $this->avisoPrueba($to, $cc) . $body;
            list($to, $cc) = [$desvio, []];
        }
        $copia = $this->listaCorreos((string) self::parametroCorreo(ParametroSistema::CORREO_COPIA));
        if (!empty($copia)) {
            $cc = array_merge($this->listaCorreos($cc), $copia);
        }
        return [$to, $cc, $body];
    }

    /** Valor de un parametro de los correos, o null si no existe. Se consulta una vez por proceso (la cola envia varios). */
    private static function parametroCorreo($codigo)
    {
        if (!array_key_exists($codigo, self::$parametros)) {
            self::$parametros[$codigo] = ParametroSistema::create()->obtenerValor($codigo, null);
        }
        return self::$parametros[$codigo];
    }

    /** Ambiente de pruebas (CORREO_DESVIAR_A): banda al inicio del correo con los destinatarios reales (no se les envia). */
    private function avisoPrueba($to, $cc)
    {
        $lista = function ($valor) {
            return htmlspecialchars(implode('; ', $this->listaCorreos($valor)), ENT_QUOTES, 'UTF-8');
        };
        return "<div style='background:#fff4ce;border:1px solid #e0c060;color:#5c4400;font:13px Segoe UI,Arial,sans-serif;padding:8px 12px'>"
            . "<b>PRUEBA</b> &middot; Para: " . $lista($to) . ($lista($cc) === '' ? '' : " &middot; CC: " . $lista($cc)) . "</div>";
    }

    /** Modo prueba: guarda destinatarios, asunto y cuerpo en un archivo .html y responde como un envío exitoso. */
    private function guardarCorreoPrueba($carpeta, $to, $cc, $subject, $body)
    {
        $lista = function ($valor) {
            return is_array($valor) ? implode(';', $valor) : (string) $valor;
        };
        $archivo = rtrim($carpeta, '/\\') . '/correo_' . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 6) . '.html';
        $cabecera = '<!-- Para: ' . $lista($to) . ' | CC: ' . $lista($cc) . ' | Asunto: ' . $subject . " -->\n";
        file_put_contents($archivo, $cabecera . $body);
        return array("status" => 1);
    }
}
