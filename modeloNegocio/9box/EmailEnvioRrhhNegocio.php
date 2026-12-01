<?php

require_once __DIR__ . '/../../modelo/9box/EmailEnvioRrhh.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/EmailEnvioUtil.php';
require_once __DIR__ . '/../../util/DateUtil.php';
//require_once __DIR__ . '/../../controlador/commons/tcpdf/tcpdf.php';
//require_once __DIR__ . '/../../controlador/commons/tcpdf/config/lang/eng.php';
//require_once __DIR__ . '/../../util/NumeroALetra/EnLetras.php';
require_once __DIR__ . '/../../modelo/9box/AsignarEvaluacion.php';

class EmailEnvioRrhhNegocio extends ModeloNegocioBase {

    /**
     * 
     * @return EmailEnvioNegocio
     */
    static function create() {
        return parent::create();
    }

    public function obtenerEmailPendientes() {
        $email = new EmailEnvioUtil();
        // Los correos de la cola no llevan adjuntos
        $attachString = null;
        $attachFilename = null;
        $arrayArchivos = null;
        $enviarCorreo = null;
        $obtenerEmailPendientes = EmailEnvioRrhh::create()->obtenerEmailPendientes();
        if ($obtenerEmailPendientes != null) {
            foreach ($obtenerEmailPendientes as $index => $item) {
                $emailId = $item['id'];
                $to = $item['destinatario'];
                $cc = $item['destinatarioCC'];
                $bcc = $item['destinatarioBCC'];
                $asunto = $item['asunto'];
                $cuerpo = $item['cuerpo'];
                $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);

                if ($enviarCorreo['status'] == '0') {
                    $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
                    $contenido = "No se envió el correo por alguna falla en el servidor.";
                    $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);

                    echo $enviarCorreo['mensaje'] . ". En ID: " . $emailId . "<br>";
                } else {
                    AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
                    $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
                    $contenido = "Correo enviado satisfactoriamente. ";
                    $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
                    
                    echo $contenido . ". En ID: " . $emailId . "<br>";
                }
            }
        }
        return $enviarCorreo;
    }

    public function obtenerPendientesEvaluacion() {
        $diasNotificacion = 15;
        $obtenerEmailPendientes = EmailEnvioRrhhNegocio::create()->obtenerEmailPendientes();
        $respuestaPendientes = EmailEnvioRrhh::create()->obtenerPendientesEvaluacion($diasNotificacion);
        if (!ObjectUtil::isEmpty($respuestaPendientes)) {
            $envio = EmailEnvioRrhhNegocio::create()->enviarPendientesEvaluacion($respuestaPendientes);
        }
        return $respuestaPendientes;
    }

    public function enviarPendientesEvaluacion($respuestaPendientes) {
//        $cuerpo = [];
        $email = new EmailEnvioUtil();
        $asunto = 'Colaboradores pendientes de evaluacion de periodo de prueba';
//        $to = $respuestaPendientes[0]['correo_rrhh'];
        //   $to = 'kvalderrama@imaginatecperu.com'; //jefatura
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>"
                . "<head>"
                . " <style> body { background-color:#eee;background-image:none; background-repeat:repeat;color:#333; font-family:Helvetica,Arial,sans-serif;line-height:1.25}"
                . "</style>"
                . "</head>"
                . "<body>"
                . "<table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>"
                . "<tbody>"
                . "<tr>"
                . " <tbody>"
                . "<tr> <td align='center' valign='top'>"
                . "<table border='0' cellpadding='20' cellspacing='0' width='700'>"
                . "<tbody>"
                . "<tr>"
                . "<td align='center' valign='top'>"
                . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>"
                . "<tbody><tr> <td align='center' valign='top'>"
                . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>"
                . "<tbody> <tr>"
                . "<td align='center' valign='middle' style='padding: 10;'>"
                . "<a target='_blank'><img src='https://ovofresh.imaginatechnologies.com/vistas/images/logoOlympic.png' title='RCOORP' width='90px' height='100px'></a>"
                . "</td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr>"
                . "<td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>"
                . "<table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>"
                . "<tbody> <tr>"
                . " <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "<td style='border-top: solid #007e96 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "<td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr>"
                . " <td align='center' valign='top'>"
                . "<table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>"
                . "<tbody>"
                . "<tr>"
                . "<td align='center' valign='middle' style='background-color:#035976;color:white;font-size:16px; padding: 15px;'> LISTA COLABORADORES PARA CIERRE DE CONTRATO </td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr><br><br>"
                . "<table  style='font-size:16px; padding:20px 10px 0px;'  cellspacing='0' cellpadding='0' border='0'>"
                . "<tr><td style='text-align: justify;font-size:14px;  '>"
                . "<b>Estimados Sres:</b><br><br>"
                . "Se les notifica por medio de este correo que faltan <b>15 dias</b> para la finalizacion de la evaluacion del periodo de prueba de los siguientes colaboradores:"
                . "</td></tr></table>"
                . "<table width='100%' style='font-size:16px; padding:20px 10px 0px;'  cellspacing='0' cellpadding='0' border='0'>"
                . "<tr>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Documento</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:60%;'><b>Nombres</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Fecha Ingreso</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Fecha Finalizacion</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Estado</b></td>"
                . "</tr></table>"
        ;

        $cuerposCorreo = array();
        foreach ($respuestaPendientes as $index => $item) {
            $dni = $item['dni'];
            $nombres = $item['nombres'];
            $fecha_ingreso = $item['fecha_ingreso'];
            $fecha_finalizacion = $item['fecha_finalizacion'];
            $to = $item['correo_rrhh'];
            $cc = $item['correo_revisor'];
            //$bcc = $item['correo_gerente'];


            $cuerpoDetalle = "<table width='100%'  style='border-collapse: collapse; border: 1px;padding:20px 10px 0px;' cellspacing='0' cellpadding='0' border='0'>"
                    . "<tr>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $dni . "</td>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:60%;'>" . $nombres . "</td>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $fecha_ingreso . "</td>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $fecha_finalizacion . "</td>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>Pendiente de Evaluacion</td>"
                    . "</tr></table>";
            // $i++;
            //Crear contenido de correo por destinatario
            $correoEncontrado = array_search($cc, array_column($cuerposCorreo, 'correo'));
            if ($correoEncontrado === false) {
                array_push($cuerposCorreo, array("correo" => $cc, "cuerpo" => ($cuerpo . $cuerpoDetalle)));
            } else {
                $cuerposCorreo[array_search($cc, array_column($cuerposCorreo, 'correo'))]["cuerpo"] .= $cuerpoDetalle;
            }
            if ($cc != $to) {
                $correoEncontrado = array_search($to, array_column($cuerposCorreo, 'correo'));
                if ($correoEncontrado === false) {
                    array_push($cuerposCorreo, array("correo" => $to, "cuerpo" => ($cuerpo . $cuerpoDetalle)));
                } else {
                    $cuerposCorreo[array_search($to, array_column($cuerposCorreo, 'correo'))]["cuerpo"] .= $cuerpoDetalle;
                }
            }
        }

        $cuerpo = "<tr>"
                . " <td align='cente' valign='top'>"
                . "<table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>"
                . " <tbody>"
                . "<tr>"
                . "<td align='center' valign='middle'>"
                . "<div>"
                . "<small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado s&oacute;lo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buz&oacute;n de correo sin supervisi&oacute;n.</small>"
                . "'<small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por  <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.'  width='90px'></a></small>"
                . "</div>"
                . " </td>"
                . "</tr>"
                . "</tbody>"
                . "</table>";

        foreach ($cuerposCorreo as $correoCuerpoEnvio) {
            $correoCuerpoEnvio["cuerpo"] .= $cuerpo;

            $guardarEmailEnvio = AsignarEvaluacion::create()->guardarEmailEnvio($correoCuerpoEnvio["correo"], $asunto, $correoCuerpoEnvio["cuerpo"], $intentos, $log, null, null, $usuario);
            $emailId = $guardarEmailEnvio[0]['id'];
            $enviarCorreo = $email->envio($correoCuerpoEnvio["correo"], null, null, $asunto, $correoCuerpoEnvio["cuerpo"], $attachString, $attachFilename, $arrayArchivos);

            if ($enviarCorreo[status] == '0') {
                $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
                $contenido = "No se envió el correo por alguna falla en el servidor.";
                $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);

                echo $enviarCorreo[mensaje] . ". En ID: " . $emailId . "<br>";
            } else {
                AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
                $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
                $contenido = "Correo enviado satisfactoriamente. ";
                $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
            }
        }
    }

    public function obtenerResultados() {
        $obtenerEmailPendientes = EmailEnvioRrhhNegocio::create()->obtenerEmailPendientes();
        $correosRRHH = EmailEnvioRrhh::create()->obtenerCorreosElectronicosRrhh();
        if (ObjectUtil::isEmpty($correosRRHH)) {
            echo "No se obtuvieron los correos necesarios de RRHH" . "<br>";
            return;
        }
        $listaCierre = [];
        $colaboradores = [];
        $respuesta = EmailEnvioRrhh::create()->obtenerResultados();
        if (!ObjectUtil::isEmpty($respuesta)) {
            foreach ($respuesta as $index => $item) {
                $dni = $item['dni'];
                $nombres = $item['nombres'];
                $cantidad_preguntas = $item['cantidad_preguntas'];
                $resultados = number_format($item['valor'] * 100 / ($cantidad_preguntas * 4 ), 2, '.', '');
                $correoJefe = $item['correo_revisor'];
                $correoGerente = null; //$item['correo_gerente'];
                $correoRRHH = $correosRRHH[0]["correos_rrhh"];
                $listaCierre = array();
                array_push($listaCierre, $dni, $nombres, $resultados, $correoJefe, $correoGerente, $correoRRHH);
                $datosEnvio = array_push($colaboradores, $listaCierre);
            }
            $emailEnvio = EmailEnvioRrhhNegocio::create()->enviarEmail($colaboradores);
        }
        return $emailEnvio;
    }

    public function enviarEmail($colaboradores) {
        $email = new EmailEnvioUtil();
        $asunto = 'Colaboradores para cierre de contrato';
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>"
                . "<head>"
                . " <style> body { background-color:#eee;background-image:none; background-repeat:repeat;color:#333; font-family:Helvetica,Arial,sans-serif;line-height:1.25}"
                . "</style>"
                . "</head>"
                . "<body>"
                . "<table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>"
                . "<tbody>"
                . "<tr>"
                . " <tbody>"
                . "<tr> <td align='center' valign='top'>"
                . "<table border='0' cellpadding='20' cellspacing='0' width='700'>"
                . "<tbody>"
                . "<tr>"
                . "<td align='center' valign='top'>"
                . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>"
                . "<tbody><tr> <td align='center' valign='top'>"
                . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>"
                . "<tbody> <tr>"
                . "<td align='center' valign='middle' style='padding: 10;'>"
                . "<a target='_blank'><img src='https://ovofresh.imaginatechnologies.com/vistas/images/logoOlympic.png' title='RCOORP' width='90px' height='100px'></a>"
                . "</td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr>"
                . "<td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>"
                . "<table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>"
                . "<tbody> <tr>"
                . " <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "<td style='border-top: solid #007e96 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "<td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr>"
                . " <td align='center' valign='top'>"
                . "<table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>"
                . "<tbody>"
                . "<tr>"
                . "<td align='center' valign='middle' style='background-color:#035976;color:white;font-size:16px; padding: 15px;'> LISTA COLABORADORES PARA CIERRE DE CONTRATO </td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr><br><br>"
                . "<table  style='font-size:16px; padding:20px 10px 0px;'  cellspacing='0' cellpadding='0' border='0'>"
                . "<tr><td style='text-align: justify;font-size:14px;  '>"
                . "<b>Estimados Sres:</b><br><br>"
                . "Se les notifica por medio de este correo que los siguientes colaboradores no aprobaron la evaluacion del periodo de prueba por tal motivo se les debe gestionar el cierre del contrato:"
                . "</td></tr></table>"
                . "<table width='100%' style='font-size:16px; padding:20px 10px 0px;'  cellspacing='0' cellpadding='0' border='0'>"
                . "<tr>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Documento</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:60%;'><b>Nombres</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Resultado(%)</b></td>"
                . "</tr></table>"
                . "<tr>"
        ;

        $cuerposCorreo = array();
        foreach ($colaboradores as $index => $item) {
            $dni = $item[0];
            $nombres = $item[1];
            $resultado = $item[2];
            $cc = $item[3]; //jefatura
            $to = $item[5]; //rrhh

            $cuerpoDetalle = "<table width='100%'  style='border-collapse: collapse; border: 1px;padding:20px 10px 0px;' cellspacing='0' cellpadding='0' border='0'>"
                    . "<tr>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $dni . "</td>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:60%;'>" . $nombres . "</td>"
                    . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $resultado . "</td>"
                    . "</tr></table>";

            //Crear contenido de correo por destinatario
            $correoEncontrado = array_search($cc, array_column($cuerposCorreo, 'correo'));
            if ($correoEncontrado === false) {
                array_push($cuerposCorreo, array("correo" => $cc, "cuerpo" => ($cuerpo . $cuerpoDetalle)));
            } else {
                $cuerposCorreo[array_search($cc, array_column($cuerposCorreo, 'correo'))]["cuerpo"] .= $cuerpoDetalle;
            }
            if ($cc != $to) {
                $correoEncontrado = array_search($to, array_column($cuerposCorreo, 'correo'));
                if ($correoEncontrado === false) {
                    array_push($cuerposCorreo, array("correo" => $to, "cuerpo" => ($cuerpo . $cuerpoDetalle)));
                } else {
                    $cuerposCorreo[array_search($to, array_column($cuerposCorreo, 'correo'))]["cuerpo"] .= $cuerpoDetalle;
                }
            }
        }

        $cuerpo = "<tr>"
                . " <td align='cente' valign='top'>"
                . "<table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>"
                . " <tbody>"
                . "<tr>"
                . "<td align='center' valign='middle'>"
                . "<div>"
                . "<small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado s&oacute;lo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buz&oacute;n de correo sin supervisi&oacute;n.</small>"
                . "'<small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por  <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.'  width='90px'></a></small>"
                . "</div>"
                . " </td>"
                . "</tr>"
                . "</tbody>"
                . "</table>";

        foreach ($cuerposCorreo as $correoCuerpoEnvio) {
            $correoCuerpoEnvio["cuerpo"] .= $cuerpo;

            $guardarEmailEnvio = AsignarEvaluacion::create()->guardarEmailEnvio($correoCuerpoEnvio["correo"], $asunto, $correoCuerpoEnvio["cuerpo"], $intentos, $log, null, null, $usuario);
            $emailId = $guardarEmailEnvio[0]['id'];

            $enviarCorreo = $email->envio($correoCuerpoEnvio["correo"], null, null, $asunto, $correoCuerpoEnvio["cuerpo"], $attachString, $attachFilename, $arrayArchivos);

            if ($enviarCorreo[status] == '0') {
                $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
                $contenido = "No se envió el correo por alguna falla en el servidor.";
                $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);

                echo $enviarCorreo[mensaje] . ". En ID: " . $emailId . "<br>";
            } else {
                AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
                $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
                $contenido = "Correo enviado satisfactoriamente. ";
                $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
            }
        }
        return $enviarCorreo;
    }

//    public function prepararPdfPendientesEvaluacion($respuestaPendientes) {
//        $pdf = new TCPDF();
//        $pdf->AddPage();
//        $pdf->SetFont('arial', 'B', 14);
//        // Title	
//        $pdf->writeHTMLCell(0, 0, '', '', "<h4>"."Colaboradores Pendientes de Evaluacion de periodo de prueba"."</h4>", 0, 1, 0, true, 'R', true);
////        $this->writeHTMLCell(0, 0, '', '', "<h5>" . $this->cabecera2 . "</h5>", 0, 1, 0, true, 'R', true);
//    
//        $pdf->Output('C:\wamp\www\ecosacEvaluacionDesempenio\util\uploads\9box\miPdf.pdf');
//    }

    public function obtenerPendientesEvaluacionDesempenioPotencial() {
        $respuestaPendientes = EmailEnvioRrhh::create()->obtenerPendientesEvaluacionDesempenioPotencial();
        if (!ObjectUtil::isEmpty($respuestaPendientes)) {
            $envio = EmailEnvioRrhhNegocio::create()->enviarPendientesEvaluacionDesempenioPotencial($respuestaPendientes);
        }
        $obtenerEmailPendientes = EmailEnvioRrhhNegocio::create()->obtenerEmailPendientes();
        return $respuestaPendientes;
    }

    public function enviarPendientesEvaluacionDesempenioPotencial($respuestaPendientes) {
//        $cuerpo = [];
        $email = new EmailEnvioUtil();
        $asunto = 'Colaboradores pendientes de evaluacion de desempeño y/o potencial';
//        $to = $respuestaPendientes[0]['correo_rrhh'];
        //   $to = 'kvalderrama@imaginatecperu.com'; //jefatura
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>"
                . "<head>"
                . " <style> body { background-color:#eee;background-image:none; background-repeat:repeat;color:#333; font-family:Helvetica,Arial,sans-serif;line-height:1.25}"
                . "</style>"
                . "</head>"
                . "<body>"
                . "<table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>"
                . "<tbody>"
                . "<tr>"
                . " <tbody>"
                . "<tr> <td align='center' valign='top'>"
                . "<table border='0' cellpadding='20' cellspacing='0' width='700'>"
                . "<tbody>"
                . "<tr>"
                . "<td align='center' valign='top'>"
                . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>"
                . "<tbody><tr> <td align='center' valign='top'>"
                . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>"
                . "<tbody> <tr>"
                . "<td align='center' valign='middle' style='padding: 10;'>"
                . "<a target='_blank'><img src='https://ovofresh.imaginatechnologies.com/vistas/images/logoOlympic.png' title='RCOORP' width='90px' height='100px'></a>"
                . "</td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr>"
                . "<td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>"
                . "<table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>"
                . "<tbody> <tr>"
                . " <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "<td style='border-top: solid #007e96 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "<td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>"
                . "<p>&nbsp;</p>"
                . "</td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr>"
                . " <td align='center' valign='top'>"
                . "<table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>"
                . "<tbody>"
                . "<tr>"
                . "<td align='center' valign='middle' style='background-color:#035976;color:white;font-size:16px; padding: 15px;'> LISTA COLABORADORES PENDIENTES EVALUACIÓN DESEMPEÑO Y/O COMPETENCIAS </td>"
                . "</tr>"
                . "</tbody>"
                . "</table>"
                . "</td>"
                . "</tr>"
                . "<tr><br><br>"
                . "<table  style='font-size:16px; padding:20px 10px 0px;'  cellspacing='0' cellpadding='0' border='0'>"
                . "<tr><td style='text-align: justify;font-size:14px;  '>"
                . "<b>Estimado colaborador:</b><br><br>"
                . "Se les notifica por medio de este correo que aun no se ha finalizado la evaluación de objetivos y/o competencias de los siguientes colaboradores a su cargo:"
                . "</td></tr></table>"
                . "<table width='100%' style='font-size:16px; padding:20px 10px 0px;'  cellspacing='0' cellpadding='0' border='0'>"
                . "<tr>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Documento</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:60%;'><b>Nombres</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Usuario</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Desempeño</b></td>"
                . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'><b>Potencial</b></td>"
                . "</tr></table>"
        ;

        $cuerposCorreo = array();
        foreach ($respuestaPendientes as $index => $item) {
            $dni = $item['nro_documento'];
            $nombres = $item['nombres'];
            $usuarioPersona = $item['usuario'];
            $estadoDesempenio = (ObjectUtil::isEmpty($item['estado_desempenio']) ? "(No asignado)" : $item['estado_desempenio']);
            $estadoPotencial = (ObjectUtil::isEmpty($item['estado_potencial']) ? "(No asignado)" : $item['estado_potencial']);
            $to = $item['correo_revisor'];

            if (!ObjectUtil::isEmpty($to)) {
                $cuerpoDetalle = "<table width='100%'  style='border-collapse: collapse; border: 1px;padding:20px 10px 0px;' cellspacing='0' cellpadding='0' border='0'>"
                        . "<tr>"
                        . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $dni . "</td>"
                        . "<td style='text-align:left;font-size:14px;line-height:1;width:60%;'>" . $nombres . "</td>"
                        . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $usuarioPersona . "</td>"
                        . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $estadoDesempenio . "</td>"
                        . "<td style='text-align:left;font-size:14px;line-height:1;width:20%;'>" . $estadoPotencial . "</td>"
                        . "</tr></table>";

                //Crear contenido de correo por destinatario
                $correoEncontrado = array_search($to, array_column($cuerposCorreo, 'correo'));
                if ($correoEncontrado === false) {
                    array_push($cuerposCorreo, array("correo" => $to, "cuerpo" => ($cuerpo . $cuerpoDetalle)));
                } else {
                    $cuerposCorreo[array_search($to, array_column($cuerposCorreo, 'correo'))]["cuerpo"] .= $cuerpoDetalle;
                }
            }
        }

        $cuerpo = "<tr>"
                . " <td align='cente' valign='top'>"
                . "<table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>"
                . " <tbody>"
                . "<tr>"
                . "<td align='center' valign='middle'>"
                . "<div>"
                . "<small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado s&oacute;lo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buz&oacute;n de correo sin supervisi&oacute;n.</small>"
                . "'<small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por  <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.'  width='90px'></a></small>"
                . "</div>"
                . " </td>"
                . "</tr>"
                . "</tbody>"
                . "</table>";

        foreach ($cuerposCorreo as $correoCuerpoEnvio) {
            $correoCuerpoEnvio["cuerpo"] .= $cuerpo;

            $guardarEmailEnvio = AsignarEvaluacion::create()->guardarEmailEnvio($correoCuerpoEnvio["correo"], $asunto, $correoCuerpoEnvio["cuerpo"], $intentos, $log, null, null, $usuario);
//            $emailId = $guardarEmailEnvio[0]['id'];
//            $enviarCorreo = $email->envio($correoCuerpoEnvio["correo"], null, null, $asunto, $correoCuerpoEnvio["cuerpo"], $attachString, $attachFilename, $arrayArchivos);
//
//            if ($enviarCorreo[status] == '0') {
//                $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
//                $contenido = "No se envió el correo por alguna falla en el servidor.";
//                $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
//
//                echo $enviarCorreo[mensaje] . ". En ID: " . $emailId . "<br>";
//            } else {
//                AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
//                $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
//                $contenido = "Correo enviado satisfactoriamente. ";
//                $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
//            }            
        }
    }

    public function sincronizarPersonas() {
        return EmailEnvioRrhh::create()->sincronizarPersonas();
    }


}
