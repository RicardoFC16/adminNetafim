<?php

require_once __DIR__ . '/../modelo/exceptions/WarningException.php';

/**
 * Archivos adjuntos que llegan en base64 desde las pantallas (evidencias, sustentos): validación, guardado con un
 * nombre único en una carpeta privada de util/archivos (sin acceso web, ver util/archivos/.htaccess), lectura para
 * descargar y borrado. Lo usa la evaluación de competencias; el PDI tiene la misma lógica en PdiNegocio y podría
 * pasar a usar esta clase.
 *
 * Uso: $adjuntos = new ArchivoAdjuntoUtil('competencias', ['pdf', 'docx'], 5, 3);
 *      foreach ($adjuntos->validar($archivos) as $a) { $guardado = $adjuntos->escribir($a); ... }
 */
class ArchivoAdjuntoUtil
{
    const LARGO_NOMBRE = 200;

    private $carpeta;
    private $extensiones;
    private $maximoMb;
    private $maximoArchivos;

    /**
     * @param string $carpeta subcarpeta de util/archivos
     * @param array $extensiones permitidas, en minúsculas
     * @param float $maximoMb tamaño máximo del total de archivos de un envío
     * @param int $maximoArchivos máximo de archivos de un envío (0 = no se permiten)
     */
    public function __construct($carpeta, array $extensiones, $maximoMb, $maximoArchivos)
    {
        $this->carpeta = __DIR__ . '/archivos/' . trim($carpeta, '/') . '/';
        $this->extensiones = $extensiones;
        $this->maximoMb = (float) $maximoMb;
        $this->maximoArchivos = (int) $maximoArchivos;
    }

    /** Lista de extensiones a partir de un texto separado por comas ("pdf, .docx" -> ['pdf', 'docx']). */
    public static function extensionesDeTexto($texto)
    {
        $extensiones = array_map(function ($e) {
            return strtolower(ltrim(trim($e), '.'));
        }, explode(',', (string) $texto));
        return array_values(array_filter($extensiones, 'strlen'));
    }

    /** Reglas para la pantalla: extensiones, tamaño máximo y cantidad máxima. */
    public function reglas()
    {
        return ['extensiones' => $this->extensiones, 'maximoMb' => $this->maximoMb, 'maximoArchivos' => $this->maximoArchivos];
    }

    /**
     * Valida nombre, extensión, cantidad y tamaño de los archivos ([['name', 'base64']]); los que vienen sin nombre o
     * sin contenido se ignoran. Devuelve [['nombre', 'contenido', 'tamano']].
     */
    public function validar(array $archivos)
    {
        $limpios = [];
        $total = 0;
        foreach ($archivos as $archivo) {
            $nombre = trim(isset($archivo['name']) ? basename((string) $archivo['name']) : '');
            $base64 = isset($archivo['base64']) ? (string) $archivo['base64'] : '';
            if ($nombre === '' || $base64 === '') {
                continue;
            }
            if (mb_strlen($nombre, 'UTF-8') > self::LARGO_NOMBRE) {
                throw new WarningException('El nombre del archivo ' . $nombre . ' supera los ' . self::LARGO_NOMBRE . ' caracteres.');
            }
            $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            if (!in_array($extension, $this->extensiones, true)) {
                throw new WarningException('El tipo de archivo de ' . $nombre . ' no está permitido (' . implode(', ', $this->extensiones) . ').');
            }
            $contenido = base64_decode(strpos($base64, ';base64,') !== false ? explode(';base64,', $base64, 2)[1] : $base64, true);
            if ($contenido === false || $contenido === '') {
                throw new WarningException('No se pudo leer el archivo ' . $nombre . '.');
            }
            $total += strlen($contenido);
            $limpios[] = ['nombre' => $nombre, 'contenido' => $contenido, 'tamano' => strlen($contenido)];
        }
        if (count($limpios) > $this->maximoArchivos) {
            throw new WarningException($this->maximoArchivos > 0
                ? 'Puede adjuntar hasta ' . $this->maximoArchivos . ' archivo(s).' : 'No se permiten archivos adjuntos.');
        }
        if ($total > $this->maximoMb * 1024 * 1024) {
            throw new WarningException('Los archivos superan el tamaño máximo de ' . $this->maximoMb . ' MB en total.');
        }
        return $limpios;
    }

    /** Guarda el archivo con un nombre único en la carpeta y devuelve ese nombre. */
    public function escribir(array $archivo)
    {
        if (!is_dir($this->carpeta) && !mkdir($this->carpeta, 0775, true)) {
            throw new WarningException('No se pudo preparar la carpeta de archivos.');
        }
        $nombre = bin2hex(random_bytes(12)) . '.' . strtolower(pathinfo($archivo['nombre'], PATHINFO_EXTENSION));
        if (file_put_contents($this->carpeta . $nombre, $archivo['contenido']) === false) {
            throw new WarningException('No se pudo guardar el archivo ' . $archivo['nombre'] . '.');
        }
        return $nombre;
    }

    /** Archivo para descargar: ['nombre', 'base64']. */
    public function leer($guardado, $nombre)
    {
        $ruta = $this->carpeta . basename((string) $guardado);
        if (!is_file($ruta)) {
            throw new WarningException('El archivo ya no está disponible.');
        }
        return ['nombre' => $nombre, 'base64' => base64_encode(file_get_contents($ruta))];
    }

    public function borrar($guardado)
    {
        $ruta = $this->carpeta . basename((string) $guardado);
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }
}
