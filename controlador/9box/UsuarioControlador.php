<?php

require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PerfilNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/CargoNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
require_once __DIR__ . '/../../util/ImportacionExcel.php';
require_once __DIR__ . '/../../util/excelHelper.php';


/**
 * Description of UsuarioControlador
 *
 * @author CHL007
 */
class UsuarioControlador extends ControladorBase
{
  public function getAll()
  {
    return UsuarioNegocio::create()->getAll();
  }
  public function getAllRecursos()
  {
    $usuarioId = $this->getUsuarioId();
    return UsuarioNegocio::create()->getAllRecursos($usuarioId);
  }
  public function getUsuario()
  {
    $usuarioId = $this->getParametro("id");
    return UsuarioNegocio::create()->getAll($usuarioId);
  }
  public function getAllUsuarios()
  {
    return UsuarioNegocio::create()->getAllUsuarios();
  }

  public function save()
  {
    $usuarioCodAd = $this->getParametro("usuarioId");
    $perfiles = $this->getParametro("perfiles");
    $estado = $this->getParametro("estado");
    $usuarioCreacion = $this->getUsuarioId();

    $this->setCommitTransaction();
    return UsuarioNegocio::create()->guardarUsuario($usuarioCodAd, $perfiles, $estado, $usuarioCreacion);
  }
  public function delete()
  {
    $id = $this->getParametro("id");

    return UsuarioNegocio::create()->delete($id);
  }
  public function activar()
  {
    $id = $this->getParametro("id");
    return UsuarioNegocio::create()->activarUsuario($id);
  }

  public function getAllPerfil()
  {
    return PerfilNegocio::create()->getAll();
  }

  public function getAllCargos()
  {
    return CargoNegocio::create()->getAll();
  }



  public function exportarExcel()
  {
    $this->setTransaction();
    $usuarioCreacion = $this->getUsuarioId();
    $file = $this->getParametro("fileData");

    
    $response = UsuarioNegocio::create()->subirExcelUsuarios( $file );


    $xml = UsuarioNegocio::create()->generarXMl("subidaUsuarios.xlsx");

    $response =  UsuarioNegocio::create()->insertUsuariosXML($xml);
    return $response;
  }
}
