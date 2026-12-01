<?php

require_once __DIR__ . '/Configuraciones.php';

/**
 * Plantilla comun de los correos del 9Box (aviso de evaluaciones, feedback...): logo de la empresa, banda de color
 * con el contexto y el titulo, contenido, boton opcional y pie. Hecha con tablas y estilos en linea para que se vea
 * igual en Outlook, Gmail y el celular.
 */
class PlantillaCorreoUtil
{
    const COLOR = '#ae261e';
    const URL_LOGOS = 'https://ovofresh.imaginatechnologies.com/vistas/images/';
    const LOGOS = [1 => 'logoOlympic.png', 2 => 'SDEPiura.png', 3 => 'SouthAmerican.png', 4 => 'logoZeus.png'];
    /** Logo de Imagina en el pie (254 x 97, WebP: Outlook de escritorio en Windows muestra el texto alternativo). */
    const LOGO_IMAGINA = 'https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077';

    public static function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Texto listo para la cola de correos (email_envio): la conexion de la aplicacion es utf8 de 3 bytes y no puede
     * guardar caracteres de 4 bytes (emojis y otros). En el cuerpo HTML se convierten a entidades (el correo los
     * muestra igual); en el asunto, que no admite HTML, se quitan.
     */
    public static function paraCola($texto, $html)
    {
        $texto = (string) $texto;
        return $html ? mb_encode_numericentity($texto, [0x10000, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8')
            : trim(preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $texto));
    }

    /** Logo de la empresa (empresa.id); Olympic si no se conoce. */
    public static function logo($empresaId)
    {
        return isset(self::LOGOS[(int) $empresaId]) ? self::LOGOS[(int) $empresaId] : self::LOGOS[1];
    }

    /** URL del sistema para el boton (vacia fuera de una peticion web, p. ej. en tareas programadas). */
    public static function urlSistema()
    {
        return isset($_SERVER['HTTP_HOST']) ? Configuraciones::url_base() : '';
    }

    /**
     * @param string $antetitulo texto pequeño sobre el titulo (p. ej. "FEEDBACK · PERÍODO 2026"), ya escapado o simple
     * @param string $titulo titulo del correo (texto simple)
     * @param string $contenido HTML del cuerpo (parrafos, tarjetas)
     * @param string|null $boton texto del boton; $url su destino (sin URL no se muestra)
     */
    public static function armar($empresaId, $antetitulo, $titulo, $contenido, $boton = null, $url = '')
    {
        $e = 'PlantillaCorreoUtil::e';
        return "<!doctype html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'></head>"
            . "<body style='margin:0;padding:0;background:#f2f4f8'>"
            . "<table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#f2f4f8;font-family:Segoe UI,Helvetica,Arial,sans-serif'>"
            . "<tr><td align='center' style='padding:24px 12px'>"
            . "<table role='presentation' width='600' cellpadding='0' cellspacing='0' border='0' style='max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e3e8f0'>"
            . "<tr><td align='center' style='padding:22px 24px 14px'>"
            . "<img src='" . self::URL_LOGOS . $e(self::logo($empresaId)) . "' alt='Olympic' width='180' style='display:block;max-width:180px;height:auto;border:0'></td></tr>"
            . "<tr><td style='background:" . self::COLOR . ";padding:20px 28px'>"
            . "<div style='color:#f6d4d1;font-size:12px;font-weight:600;letter-spacing:.8px'>" . $e($antetitulo) . "</div>"
            . "<div style='color:#ffffff;font-size:22px;font-weight:700;margin-top:6px;line-height:1.25'>" . $e($titulo) . "</div>"
            . "</td></tr>"
            . "<tr><td style='padding:26px 28px 8px;color:#13213c;font-size:14px;line-height:1.55'>" . $contenido . "</td></tr>"
            . ($boton === null || $url === '' ? '' : "<tr><td align='center' style='padding:22px 28px 6px'>"
                . "<a href='" . $e($url) . "' style='display:inline-block;background:" . self::COLOR . ";color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 26px;border-radius:8px'>" . $e($boton) . "</a></td></tr>")
            . "<tr><td style='padding:22px 28px 24px'>"
            . "<div style='border-top:1px solid #eef1f6;padding-top:16px;color:#8a94a6;font-size:11.5px;line-height:1.5;text-align:center'>"
            . "Por favor, no responda a este correo: es un mensaje automático y las respuestas no son atendidas.<br><br>"
            . "Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer' style='color:#8a94a6'>"
            . "<img src='" . self::LOGO_IMAGINA . "' alt='Imagina Technologies S.A.C.' width='90' style='vertical-align:middle;border:0'></a>"
            . "</div></td></tr>"
            . "</table></td></tr></table></body></html>";
    }

    /** Parrafo del cuerpo (HTML ya armado). */
    public static function parrafo($html, $atenuado = false)
    {
        return "<p style='margin:0 0 12px;" . ($atenuado ? 'color:#5b6475;font-size:13px' : '') . "'>" . $html . "</p>";
    }

    /**
     * Tarjeta con un titulo y filas [['titulo', 'detalle' (opcional), 'nota' (opcional)], ...] marcadas con un check.
     */
    public static function tarjeta($titulo, array $filas)
    {
        $e = 'PlantillaCorreoUtil::e';
        $html = '';
        foreach ($filas as $f) {
            $html .= "<tr><td style='padding:12px 14px;border-bottom:1px solid #eef1f6;vertical-align:top;width:34px'>"
                . "<div style='width:26px;height:26px;border-radius:13px;background:#fbeceb;color:" . self::COLOR . ";font-weight:700;font-size:13px;text-align:center;line-height:26px'>&#10003;</div></td>"
                . "<td style='padding:12px 14px 12px 0;border-bottom:1px solid #eef1f6;vertical-align:top'>"
                . "<div style='font-size:14px;font-weight:600;color:#13213c'>" . $e($f[0])
                . (empty($f[2]) ? '' : " <span style='font-weight:400;color:#8a94a6;font-size:12px'>&middot; " . $e($f[2]) . "</span>") . "</div>"
                . (empty($f[1]) ? '' : "<div style='font-size:13px;color:#5b6475;margin-top:3px;line-height:1.45'>" . $e($f[1]) . "</div>")
                . "</td></tr>";
        }
        return "<table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0' style='border:1px solid #e3e8f0;border-radius:10px;margin:18px 0 6px'>"
            . "<tr><td colspan='2' style='padding:10px 14px;background:#f7f8fb;border-bottom:1px solid #e3e8f0;border-radius:10px 10px 0 0;font-size:12px;font-weight:700;color:#5b6475;letter-spacing:.4px'>"
            . $e(mb_strtoupper($titulo, 'UTF-8')) . "</td></tr>" . $html . "</table>";
    }
}
