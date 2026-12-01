<?php

/**
 * Validaciones comunes de la capa de negocio. Se usa con "use ValidacionesNegocio;" dentro de la clase.
 * Los errores se informan con WarningException, que el enrutador muestra como advertencia al usuario.
 */
trait ValidacionesNegocio
{

    /** Texto sin espacios dobles ni espacios especiales de Word (no-break, narrow no-break). */
    protected function texto($valor)
    {
        return trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $this->sinCaracteresExtendidos($valor)));
    }

    /** Texto multilinea: conserva los saltos de linea y quita espacios al inicio y al final. */
    protected function textoLargo($valor)
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $this->sinCaracteresExtendidos($valor)));
    }

    /**
     * Quita los caracteres de 4 bytes (emojis y similares): la conexion es utf8 de 3 bytes y al guardarlos MySQL
     * responde "Incorrect string value" (error 1366). Simbolos como ≥, × o → si se conservan.
     */
    private function sinCaracteresExtendidos($valor)
    {
        $texto = (string) $valor;
        $limpio = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $texto);
        return $limpio === null ? $texto : $limpio;
    }

    protected function validarLargo($valor, $maximo, $campo)
    {
        if (mb_strlen((string) $valor, 'UTF-8') > $maximo) {
            throw new WarningException($campo . ' no puede superar los ' . $maximo . ' caracteres.');
        }
    }

    protected function validarRequerido($valor, $mensaje)
    {
        if (trim((string) $valor) === '') {
            throw new WarningException($mensaje);
        }
    }

    /**
     * Convierte dd/mm/aaaa a aaaa-mm-dd. Devuelve null si esta vacio; lanza error si la fecha no existe.
     */
    protected function fechaIso($valor, $campo)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }
        $fecha = DateTime::createFromFormat('!d/m/Y', $valor);
        if ($fecha === false || $fecha->format('d/m/Y') !== $valor) {
            throw new WarningException('Ingrese ' . $campo . ' con el formato dd/mm/aaaa.');
        }
        return $fecha->format('Y-m-d');
    }

    /** Valida la respuesta estandar de los procedimientos (vout_exito / vout_mensaje). */
    protected function validarRespuesta($respuesta)
    {
        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException('No se obtuvo respuesta de la base de datos.');
        }
        if (isset($respuesta[0]['vout_exito']) && $respuesta[0]['vout_exito'] != 1) {
            throw new WarningException($respuesta[0]['vout_mensaje']);
        }
        return $respuesta;
    }
}
