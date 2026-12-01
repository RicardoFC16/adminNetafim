-- phpMyAdmin SQL Dump
-- version 4.1.14
-- http://www.phpmyadmin.net
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 24-07-2015 a las 15:42:40
-- Versión del servidor: 5.6.17
-- Versión de PHP: 5.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

--
-- Base de datos: `almacen`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `prueba`(in pnombre varchar(50))
select * from persona where nombres = pnombre$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_almacen_actualizar_fec_fin_cookie`(in pusuario_id int ,IN pfec_fin TIMESTAMP)
BEGIN
DECLARE mayor INT;
SET mayor = (select MAX(id) from sesion);
UPDATE sesion set fec_fin = pfec_fin WHERE id = mayor and usuario_id=pusuario_id;
SELECT '1' as vout_exito, 'La Cookie se a Actualizado' as vout_mensaje;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_almacen_insertar_cookie`(
in pcodigo varchar(50),
in pusuario_id int,
in pfec_inicio timestamp)
begin
INSERT INTO sesion (codigo,usuario_id,fec_inicio) VALUES (pcodigo,pusuario_id,pfec_inicio);
SELECT '1' as vout_exito, 'La Cookie se a insertado' as vout_mensaje;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_almacen_obtener_id_usuario`(IN pusuario VARCHAR(45))
BEGIN
	select u.id
    from usuario u
    inner join sesion s
    on u.id = s.usuario_id
    where s.codigo = pusuario and u.visible = '1' and u.estado='1';
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_almacen_validar_usuario`(IN vin_usuario VARCHAR(45),
                                            IN vin_clave VARCHAR(300))
select u.id, u.persona_id, u.usuario, u.clave,
            u.estado, u.visible, u.fec_creacion, u.usu_creacion
            from usuario u
            inner join persona p on u.persona_id = p.id
            inner join det_usu_per du on du.usuario_id = u.id
            inner join perfil pe on du.perfil_id = pe.id
            where u.usuario = vin_usuario
            and u.clave=vin_clave 
            and u.estado = '1' 
            and u.visible = '1'
            and p.estado = '1'
            and p.visible = '1'
            and du.estado = '1'
            and du.visible = '1'
            and pe.estado = '1'
            and pe.visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_actualizar_almacen`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_tipo int,
    in vin_estado varchar(1),
    in vin_comentario varchar(200)
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = null; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(a.id) from almacen a where a.id!=vin_id and a.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update almacen
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
tipo_almacen_id = vin_tipo,
comentario = vin_comentario
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'El almacen se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_actualizar_almacen_tipo`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_comentario varchar(200),
    in vin_estado varchar(1)
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(ta.id) from tipo_almacen ta where ta.id!=vin_id and ta.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update tipo_almacen
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
comentario = vin_comentario
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'el tipo de unidad se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from almacen where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update almacen set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update almacen set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_combo_almacen_tipo`()
select ta.id,ta.codigo,ta.descripcion,ta.comentario,ta.estado
from tipo_almacen ta where visible = '1' and estado='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_eliminar_almacen`(
 in vin_id int 
)
begin 
    /*if((select count(um.id) from almacen um where um.tipo_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    else*/
    if((select count(a.id) from almacen a where a.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'No existe' as vout_mensaje; 
    else 
           update almacen a 
           set a.visible = '0'
           where a.id = vin_id;
           SELECT '1' as vout_exito, 'El almacen se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_eliminar_almacen_tipo`(
 in vin_id int 
)
begin 
    if((select count(a.id) from almacen a where a.tipo_almacen_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    elseif((select count(ta.id) from tipo_almacen ta where ta.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'El tipo de almacen no existe' as vout_mensaje; 
    else 
           update tipo_almacen ta 
           set ta.visible = '0'
           where ta.id = vin_id;
           SELECT '1' as vout_exito, 'El tipo de almacen se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_insertar_almacen`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_tipo int,
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int,
IN vin_comentario VARCHAR(200)
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(a.id) FROM almacen a WHERE a.codigo =  vin_codigo and a.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO  almacen (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 tipo_almacen_id,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_tipo,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'El almacen se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_insertar_almacen_tipo`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_comentario VARCHAR(200),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(ta.id) FROM tipo_almacen ta WHERE ta.codigo =  vin_codigo and ta.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO tipo_almacen (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'El tipo de almacen se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_listar_almacen`()
select
a.id,a.codigo,a.estado,a.visible,a.descripcion as a_descripcion,a.tipo_almacen_id,a.comentario,
ta.descripcion as ta_descripcion
from almacen a
inner join tipo_almacen ta on a.tipo_almacen_id = ta.id
where a.visible = '1' and ta.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_listar_almacen_tipo`()
select ta.id,ta.codigo,ta.descripcion,ta.comentario,ta.estado
from tipo_almacen ta where visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_obtener_almacen_por_id`(
    in vin_id int
)
select id,codigo,descripcion,estado,comentario,tipo_almacen_id
from almacen where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_obtener_almacen_tipo_por_id`(
    in vin_id int
)
select id,codigo,descripcion,comentario,estado
from tipo_almacen where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_alm_tipo_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from tipo_almacen where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update tipo_almacen set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update tipo_almacen set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_actualizar_bien`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_tipo int,
    in vin_cant_minima varchar(40),
    in vin_estado varchar(1),
    in vin_comentario varchar(100)
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_cant_minima = '-1') THEN SET vin_cant_minima = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = null; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(b.id) from bien b where b.id!=vin_id and b.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update bien
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
tipo_bien_id = vin_tipo,
can_minima = vin_cant_minima,
comentario = vin_comentario
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'El bien se actualizo satiscomentariamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_actualizar_bien_tipo`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_comentario varchar(200),
    in vin_estado varchar(1)
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(um.id) from tipo_bien um where um.id!=vin_id and um.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update tipo_bien
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
comentario = vin_comentario
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'el tipo de bien se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_eliminar_bien`(
 in vin_id int 
)
begin 
    /*if((select count(um.id) from bien um where um.tipo_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    else*/
    if((select count(b.id) from bien b where b.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'No existe' as vout_mensaje; 
    else 
           update bien b 
           set b.visible = '0'
           where b.id = vin_id;
           SELECT '1' as vout_exito, 'El bien se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_eliminar_bien_tipo`(
 in vin_id int 
)
begin 
    if((select count(um.id) from bien um where um.tipo_bien_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    elseif((select count(tu.id) from tipo_bien tu where tu.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'El tipo de unidad no existe' as vout_mensaje; 
    else 
           update tipo_bien tu 
           set tu.visible = '0'
           where tu.id = vin_id;
           SELECT '1' as vout_exito, 'El tipo de bien se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_insertar_bien`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_tipo int,
in vin_cant_minima int,
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int,
IN vin_comentario varchar(250)
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_cant_minima = '') THEN SET vin_cant_minima = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(b.id) FROM bien b WHERE b.codigo =  vin_codigo and b.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO  bien (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 tipo_bien_id,
                 can_minima,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_tipo,
                 vin_cant_minima,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'La bien se registro satiscomentarioiamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_insertar_bien_tipo`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_comentario VARCHAR(200),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(um.id) FROM tipo_bien um WHERE um.codigo =  vin_codigo and um.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO tipo_bien (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'El tipo de bien se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_listar_bien`()
select
b.id,b.codigo,b.can_minima,b.comentario,b.estado,b.visible,b.descripcion as b_descripcion,b.tipo_bien_id,
tb.descripcion as tb_descripcion
from bien b
inner join tipo_bien tb on b.tipo_bien_id = tb.id
where b.visible = '1' and tb.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_listar_bien_tipo`()
select id,codigo,descripcion,comentario,estado 
from tipo_bien where visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_obtener_bien_por_id`(
    in vin_id int
)
select id,codigo,descripcion,can_minima,comentario,estado,tipo_bien_id
from bien where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bien_obtener_bien_tipo_por_id`(
    in vin_id int
)
select id,codigo,descripcion,comentario,estado
from tipo_bien where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_actualizar_colaborador`(
in vin_id int,
in vin_dni varchar(10),
in vin_nombre varchar(50),
in vin_paterno varchar(70),
IN vin_materno VARCHAR(50),
IN vin_telefono VARCHAR(50),
IN vin_celular VARCHAR(50),
IN vin_email VARCHAR(50),
IN vin_direccion VARCHAR(250),
IN vin_dir_referencia VARCHAR(250),
IN vin_estado VARCHAR(1),
IN vin_file VARCHAR(250)
)
BEGIN
    IF(vin_dni = '-1') THEN SET vin_dni = ''; END IF;
    IF(vin_nombre = '-1') THEN SET vin_nombre = ''; END IF;
    IF(vin_paterno = '-1') THEN SET vin_paterno = ''; END IF;
    IF(vin_materno = '-1') THEN SET vin_materno = ''; END IF;
    IF(vin_telefono = '-1') THEN SET vin_telefono = ''; END IF;
    IF(vin_email = '-1') THEN SET vin_email = ''; END IF;
    IF(vin_celular = '-1') THEN SET vin_celular = ''; END IF;
    IF(vin_direccion = '-1') THEN SET vin_direccion = ''; END IF;
    IF(vin_dir_referencia = '-1') THEN SET vin_dir_referencia = ''; END IF;

	IF((SELECT COUNT(p.id) FROM persona p WHERE 
    p.dni = vin_dni and 
    p.id !=vin_id > 0)) THEN
		SELECT '0' as vout_exito, 'DNI duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
    UPDATE persona p SET
                   p.dni = vin_dni,
                   p.nombres = vin_nombre,
                   p.ape_paterno = vin_paterno,
								   p.ape_materno = vin_materno,
                   p.telefono = vin_telefono,
                   p.celular = vin_celular,
                   p.email = vin_email,
                   p.direccion = vin_direccion,
                   p.dir_referencia = vin_dir_referencia,
                   p.estado = vin_estado,
                   p.imagen = vin_file
                   WHERE p.id = vin_id;
                   SELECT '1' as vout_exito, 'El Colaborador se actualizo correctamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_cambiar_estado`(
in vin_id int,
in vin_id_usu_sesion int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 if (vin_id <> vin_id_usu_sesion) then
    set INSERTED_ESTADO = (select estado from persona where id = vin_id and visible = '1');
    if INSERTED_ESTADO='1' then
        set INSERTED_ESTADO = '0';
        update persona set estado = INSERTED_ESTADO where id = vin_id and visible='1';
        select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
        select INSERTED_ESTADO as estado_nuevo; 
        
    else
        set INSERTED_ESTADO = '1';
        update persona set estado = INSERTED_ESTADO where id = vin_id and visible='1';
        select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
    end if;
        else
     SELECT '0' as vout_exito, 'No se puede cambiar el estado ,colaborador en sesion' as vout_mensaje;
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_combo_colaboradores`(
)
select p.id,p.dni,p.nombres,
concat(p.ape_paterno,' ',p.ape_materno) as apellidos,
p.telefono,p.celular,
p.email,p.direccion,
p.dir_referencia,
p.estado,
p.visible,
p.fec_creacion,
p.usu_creacion,
p.area_id,
p.imagen
from persona p
where p.visible = '1' and
p.estado='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_eliminar_colaborador`(
in vin_id int,
in vin_id_usu_sesion int
)
begin
 if (vin_id<>(select persona_id from usuario where id = vin_id_usu_sesion)) then 
     update persona p set p.visible = '0' where p.id = vin_id ;
     SELECT '1' as vout_exito, 'La  Persona se elimino con exito' as vout_mensaje;
    else
    SELECT '0' as vout_exito, 'esta en sesion' as vout_mensaje;
  end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_insertar_colaborador`(
in vin_dni varchar(10),
in vin_nombre varchar(50),
in vin_paterno varchar(70),
IN vin_materno VARCHAR(50),
IN vin_telefono VARCHAR(50),
IN vin_celular VARCHAR(50),
IN vin_email VARCHAR(50),
IN vin_direccion VARCHAR(50),
IN vin_dir_referencia VARCHAR(50),
IN vin_usu_creacion INT,
IN vin_estado VARCHAR(1),
in vin_visible varchar(50),
in vin_file varchar(500)
)
BEGIN

    IF(vin_dni = '-1') THEN SET vin_dni = ''; END IF;
    IF(vin_nombre = '-1') THEN SET vin_nombre = ''; END IF;
    IF(vin_paterno = '-1') THEN SET vin_paterno = ''; END IF;
    IF(vin_materno = '-1') THEN SET vin_materno = ''; END IF;
    IF(vin_telefono = '-1') THEN SET vin_telefono = ''; END IF;
    IF(vin_celular = '-1') THEN SET vin_celular = ''; END IF;
    IF(vin_email = '-1') THEN SET vin_email = ''; END IF;
    IF(vin_direccion = '-1') THEN SET vin_direccion = ''; END IF;
    IF(vin_dir_referencia = '-1') THEN SET vin_dir_referencia = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_file = '-1') THEN SET vin_file = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;


	IF((SELECT COUNT(p.id) FROM persona p WHERE p.dni = vin_dni AND p.visible = '1') > 0) THEN
		SELECT '0' as vout_exito, 'DNI duplicado. Intente con uno diferente.' as vout_mensaje;
        ELSEIF ((SELECT COUNT(p.id) FROM persona p WHERE p.email = vin_email AND p.visible = '1') > 0) THEN
    SELECT '0' as vout_exito, 'email duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO persona (
                dni,
								 nombres,
								 ape_paterno,
								 ape_materno,
                 telefono,
                 celular,
                 email,
                 direccion,
                 dir_referencia,
                 estado,
                 visible,
                 fec_creacion,
								 usu_creacion,
                 imagen               
                                 )
						 VALUES (vin_dni,
								 vin_nombre,
								 vin_paterno,
								 vin_materno,
                 vin_telefono,
                 vin_celular,
                 vin_email,
                 vin_direccion,
                 vin_dir_referencia,
                 vin_estado,
                 vin_visible,
								 now(),
								 vin_usu_creacion,
                 vin_file);
	END IF;
	SELECT '1' as vout_exito, 'El colaborador se registro satisfactoriamente.' as vout_mensaje;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_listar_colaboradores`(
)
select p.id,p.dni,p.nombres,
concat(p.ape_paterno,' ',p.ape_materno) as apellidos,
p.telefono,p.celular,
p.email,p.direccion,
p.dir_referencia,
p.estado,
p.visible,
p.fec_creacion,
p.usu_creacion,
p.area_id,
p.imagen
from persona p
where p.visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_col_obtener_colaborador_por_id`(
in vin_id int
)
select p.id,p.dni,
p.nombres,p.ape_paterno,
p.ape_materno,p.telefono,
p.celular,p.email,
p.direccion,p.dir_referencia,
p.estado,
p.fec_creacion,
p.usu_creacion,
p.imagen
from persona p where p.id = vin_id$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_de_prueba_codiho`()
select usuario,clave from usuario$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_emp_listar_empresas`()
select e.id,e.ruc,e.razon_social,e.estado
from empresa e
where e.visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_emp_listar_perfil_empresa`(
in vin_id int
)
select pe.id as id_per_em,pe.perfil_id,pe.empresa_id,e.id as id,e.razon_social as razon_social,pe.estado as estado from perfil_empresa pe 
inner join empresa e on e.id = pe.empresa_id
where pe.visible = '1' and e.visible and perfil_id = vin_id$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_actualizar_equivalencia`(
    in vin_id int,
    in vin_fac_alternativa decimal(10,2),
    in vin_uni_alternativa int,
    in vin_fac_base decimal(10,2),
    in vin_uni_base int
)
begin
    update unidad_equivalencia
    set uni_medida_id = vin_uni_base,
    alternativa_id = vin_uni_alternativa,
    factor_uni = vin_fac_base,
    factor_alt = vin_fac_alternativa
    where id = vin_id and visible = '1';
    
    if(SELECT ROW_COUNT()>0)then
    SELECT '1' as vout_exito, 'La equivalencia se registró satisfactoriamente.' as vout_mensaje;
    else
    SELECT '0' as vout_exito, 'upps!! sucedio un error verifique bien los datos.' as vout_mensaje;
    end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select max(estado) from unidad_equivalencia where uni_medida_id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update unidad_equivalencia set estado = INSERTED_ESTADO where uni_medida_id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update unidad_equivalencia set estado = INSERTED_ESTADO where uni_medida_id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_eliminar_equivalencia`(
 in vin_id int 
)
begin 
    /*if((select count(mb.id) from det_mov_bien mb where mb.uni_medida_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    else*/
    if((select count(ue.id) from unidad_equivalencia ue where ue.uni_medida_id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'El tipo de unidad no existe' as vout_mensaje; 
    else 
           update unidad_equivalencia ue 
           set ue.visible = '0'
           where ue.uni_medida_id = vin_id;
           SELECT '1' as vout_exito, 'la equivalencia se elimino satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_insertar_equivalencia`(
in vin_fac_alternativa int,
in vin_uni_alternativa DECIMAL(10,2),
in vin_fac_base int,
in vin_uni_base DECIMAL(10,2),
in vin_estado varchar(1),
in vin_visible varchar(1),
in vin_usu_creacion int
)
BEGIN
insert into unidad_equivalencia (
    uni_medida_id,
    alternativa_id,
    factor_uni,
    factor_alt,
    estado,
    visible,
    usu_creacion
    )
    values
     (
      vin_uni_base,
      vin_uni_alternativa,
      vin_fac_base,
      vin_fac_alternativa,
      vin_estado,
      vin_visible,
      vin_usu_creacion
    );
    if(SELECT ROW_COUNT()>0)then
    SELECT '1' as vout_exito, 'La la equivalencia se registró satisfactoriamente.' as vout_mensaje;
    else
    SELECT '0' as vout_exito, 'upps!! sucedio un error no se pudo Registrar.' as vout_mensaje;
    end if;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_listar_equivalencias`(
in vin_id int
)
select ue.id,ue.uni_medida_id,ue.alternativa_id,ue.factor_uni,ue.factor_alt,ue.estado,
um.id as unidad_id,um.descripcion as unidad_descripcion,um.simbolo as unidad_simbolo,um.unidad as unidad_base,
me.id as alt_id,me.descripcion as equi_descripcion,me.simbolo as equi_simbolo,me.unidad as unidad_alt
from unidad_equivalencia ue
inner join uni_medida um on ue.uni_medida_id = um.id 
inner join uni_medida me on ue.alternativa_id = me.id
where ue.visible = '1' and 
um.visible = '1' and 
me.visible = '1'
and ue.uni_medida_id=vin_id$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_listar_equivalencias_ids`()
select distinct(ue.uni_medida_id),ue.factor_uni,u.descripcion as unidad_descripcion,ue.estado as estado
from unidad_equivalencia ue
inner join uni_medida u on u.id = ue.uni_medida_id
where ue.visible ='1' and u.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_equi_obtener_equivalencia_por_id`(
in vin_id int 
)
select ue.id,ue.uni_medida_id,ue.alternativa_id,ue.factor_uni,ue.factor_alt,
um.id as alt_id,um.descripcion as alt_descripcion
from unidad_equivalencia ue
inner join uni_medida um on um.id = ue.alternativa_id
where ue.uni_medida_id = vin_id and ue.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_actualizar_perfil`(
in vin_id int,
in vin_codigo varchar(10),
in vin_nombre varchar(50),
in vin_descripcion varchar(70),
IN vin_estado VARCHAR(1),
IN vin_dashboard VARCHAR(1),
IN vin_email VARCHAR(1),
IN vin_monetaria VARCHAR(1),
IN vin_pant_principal INT
)
BEGIN
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_nombre = '-1') THEN SET vin_nombre = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_dashboard = '-1') THEN SET vin_dashboard = ''; END IF;
    IF(vin_email = '-1') THEN SET vin_email = ''; END IF;
    IF(vin_monetaria = '-1') THEN SET vin_monetaria = ''; END IF;
    

	IF((SELECT COUNT(p.id) FROM perfil p WHERE p.codigo = vin_codigo 
    and p.id !=vin_id > 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
    UPDATE perfil SET
                   codigo = vin_codigo,
                   nombre = vin_nombre,
                   comentario = vin_descripcion,
								   estado = vin_estado,
                   bandera_dashboard = vin_dashboard,
                   bandera_email = vin_email,
                   bandera_monetaria = vin_monetaria,
                   pant_principal = vin_pant_principal 
                   WHERE id = vin_id;
	END IF;
	SELECT '1' as vout_exito, 'El perfil se actualizo correctamente.' as vout_mensaje;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_actualizar_perfil_empresa`(
in vin_id int,
in vin_id_emp int,
in vin_estado int
)
BEGIN
    IF(vin_id = '-1') THEN SET vin_id = ''; END IF;
    IF(vin_id_emp = '-1') THEN SET vin_id_emp = ''; END IF;


    UPDATE perfil_empresa p SET
                   p.estado = vin_estado
                   WHERE p.perfil_id = vin_id and p.empresa_id = vin_id_emp and p.visible = '1';
                   SELECT '1' as vout_exito, 'Se actualizo correctamente.' as vout_mensaje;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_colaborador_por_usuario`(
 in vin_id int 
)
select p.id,p.nombres,p.ape_paterno,p.ape_materno,p.dni from persona p 
inner join usuario u on p.id = u.persona_id
where u.id = vin_id$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_combo_perfil`()
select id,codigo,nombre,comentario,bandera_monetaria,bandera_email,bandera_dashboard,estado,visible,fec_creacion,usu_creacion
from perfil where visible ='1' and estado='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_eliminar_perfil`(
in vin_id int,
in vin_id_per_sesion int
)
begin
 if (vin_id <> vin_id_per_sesion) then 
     update perfil p set p.visible = '0' where p.id = vin_id ;
     SELECT '1' as vout_exito, 'el perfil se elimino con exito' as vout_mensaje;
    else
    SELECT '0' as vout_exito, 'esta en sesion' as vout_mensaje;
  end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_insertar_det_opc_perfil`(
 in vin_perifl_id int,
 in vin_opcion_id int,
 in vin_estado varchar(1),
 in vin_visible varchar(1),
 in vin_usuario_id int
)
begin
insert into det_opc_per 
(
perfil_id,
opcion_id,
estado,
visible,
fec_creacion,
usu_creacion
) 
values (
vin_perifl_id,
vin_opcion_id,
vin_estado,
vin_visible,
now(),
vin_usuario_id
);
SELECT '1' as vout_exito, 'Las opciones se asignaron correctamente' as vout_mensaje;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_insertar_det_usu_perfil`(
in vin_usuario_id int,
in vin_perfil_id int,
in vin_usu_creacion int,
in vin_estado varchar(1),
in vin_visible varchar(1)
)
begin
insert into det_usu_per (
usuario_id,
perfil_id,
estado,
visible,
fec_creacion,
usu_creacion
) values(
vin_usuario_id,
vin_perfil_id,
vin_estado,
vin_visible,
now(),
vin_usu_creacion
);
SELECT '1' as vout_exito, 'Los datos se Registraron Correctamente se registro satisfactoriamente.' as vout_mensaje;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_insertar_perfil`(
in vin_codigo varchar(10),
in vin_nombre varchar(50),
in vin_descripcion varchar(70),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_dashboard VARCHAR(1),
IN vin_email VARCHAR(1),
IN vin_monetaria VARCHAR(1),
in vin_usu_creacion int,
in vin_pant_principal int
)
BEGIN
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_nombre = '-1') THEN SET vin_nombre = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_dashboard = '-1') THEN SET vin_dashboard = ''; END IF;
    IF(vin_email = '-1') THEN SET vin_email = ''; END IF;
    IF(vin_monetaria = '-1') THEN SET vin_monetaria = ''; END IF;


	IF((SELECT COUNT(p.id) FROM perfil p WHERE p.codigo = vin_codigo and p.visible='1' > 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO perfil (
                codigo,
								 nombre,
								 comentario,
								 estado,
                 visible,
                 bandera_dashboard,
                 bandera_email,
                 bandera_monetaria,
                 fec_creacion,
                 usu_creacion,
                 pant_principal)
						 VALUES (vin_codigo,
								 vin_nombre,
								 vin_descripcion,
								 vin_estado,
                 vin_visible,
                 vin_dashboard,
                 vin_email,
                 vin_monetaria,
								 now(),
								 vin_usu_creacion,
                 vin_pant_principal);
	END IF;
	SELECT MAX(id) as id, '1' as vout_exito, 'El perfil se registro satisfactoriamente.' as vout_mensaje FROM perfil;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_insertar_perfil_empresa`(
in vin_id_p int,
in vin_id_e int,
in vin_visible varchar(1), 
in vin_estado varchar(1) 
)
begin
insert into perfil_empresa (
 perfil_id,
 empresa_id,
 estado,visible
)
values(
vin_id_p,
vin_id_e,
vin_estado,
vin_visible
);
SELECT '1' as vout_exito, 'La empresa se registro' as vout_mensaje;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_listar_perfil`()
select id,codigo,nombre,comentario,bandera_monetaria,bandera_email,bandera_dashboard,estado,visible,fec_creacion,usu_creacion
from perfil where visible ='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_imagen_usuario`(
  in vin_id_perfil int,
  in vin_id_usuario int
 )
select p.id,p.nombres, 
 p.imagen
 from det_usu_per up
 inner join usuario u on up.usuario_id = u.id
 inner join perfil pe on up.perfil_id = pe.id
 inner join persona p on u.persona_id = p.id
 where pe.id = vin_id_perfil and u.id = vin_id_usuario
 and u.visible = '1'
 and pe.visible='1'
 and p.visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menuh_perfil`(
    in  vin_perdecesor_id INT,
    in  vin_perfil_id int
)
select o.id,o.nombre,o.url,o.orden from opcion o 
 where o.opcion_id_predecesor = vin_perdecesor_id
 and o.id in (select opcion_id from det_opc_per where perfil_id = vin_perfil_id and estado = '1' and visible = '1')
 and o.estado = '1'
 and o.visible = '1'
 order by o.orden asc$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menuh_usuario`(IN vin_usuario_id INT,
IN vin_opcion_id_predecesor INT)
BEGIN
    IF(vin_usuario_id = '-1') THEN
        SELECT '0' as vout_exito, 'Perfil incorrecto. Por favor comuníquese con la mesa de ayuda.' as vout_mensaje;
    ELSEIF(vin_opcion_id_predecesor = '-1') THEN
        SELECT '0' as vout_exito, 'Esta opción no tiene hijos.' as vout_mensaje;
    ELSE
        SELECT distinct o.id, o.nombre as text, o.url, o.orden, o.ind_tiene_hijo
        FROM opcion o, det_opc_per d, det_usu_per pu
        WHERE d.perfil_id = pu.perfil_id
        AND pu.usuario_id = vin_usuario_id
        AND pu.estado = '1'
        AND pu.visible = '1'
        AND d.estado = '1'
        AND d.visible = '1'
        AND o.opcion_id_predecesor = vin_opcion_id_predecesor
        AND o.id = d.opcion_id
        AND o.estado = '1'
        AND o.visible = '1'
        ORDER BY o.orden asc;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menuh_usuario2`(in vin_perdecesor_id int)
select id,nombre,url from opcion 
where opcion_id_predecesor = vin_perdecesor_id and estado='1' and visible='1' ORDER BY orden asc$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menup`()
select id,opcion_id_predecesor,nombre  as text,descripcion,
    url,orden,ind_tiene_hijo,estado,visible,fec_creacion,usu_creacion 
    from opcion where opcion_id_predecesor is null and estado = '1' and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menup_perfil`(in vin_perfil_id int)
select op.id, op.nombre as text, op.url, op.orden, op.ind_tiene_hijo,op.icono from opcion op where id in( 
select o.opcion_id_predecesor from  opcion o 
         inner join det_opc_per po on o.id = po.opcion_id
         where po.perfil_id = vin_perfil_id 
         and o.estado = '1'
         and o.visible = '1'
         and po.estado = '1'
         and po.visible = '1')$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menup_usuario`(IN vin_usuario_id INT)
BEGIN
  IF(vin_usuario_id = '-1') THEN
    SELECT '0' as vout_exito, 'Perfil incorrecto. Por favor comuníquese con la mesa de ayuda.' as vout_mensaje;
	ELSE
		SELECT o.id, o.nombre as text, o.url, o.orden, o.ind_tiene_hijo
		FROM opcion o, det_opc_per d, det_usu_per pu
    WHERE d.perfil_id = pu.perfil_id
    AND pu.usuario_id = vin_usuario_id
    AND d.estado = '1'
    AND d.visible = '1'
    AND pu.estado = '1'
    AND pu.visible = '1'
    AND o.opcion_id_predecesor is null
    AND o.id = d.opcion_id
    AND o.estado = '1'
    AND o.visible = '1'
    ORDER BY o.orden asc;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_menu_usuario`(IN vin_perfil_id INT)
BEGIN
	IF(vin_perfil_id = '-1') THEN 
		SELECT '0' as vout_exito, 'Perfil incorrecto. Por favor comuníquese con la mesa de ayuda.' as vout_mensaje;
	ELSE
		SELECT o.id, o.nombre as text, o.url, o.orden
		FROM opcion o, det_opc_per d
		WHERE o.opcion_id_predecesor is null
		AND d.perfil_id = vin_perfil_id
		AND o.id = d.opcion_id
		AND o.estado = '1'
		AND o.visible = '1'
		UNION
		SELECT o.id, o.nombre, o.url, (SELECT op.orden FROM opcion op WHERE op.id = o.opcion_id_predecesor) + (0.1 * o.orden) 'orden'
		FROM opcion o, det_opc_per d
		WHERE o.opcion_id_predecesor is not null
		AND d.perfil_id = vin_perfil_id
		AND o.id = d.opcion_id
		AND o.estado = '1'
		AND o.visible = '1'
		ORDER BY orden asc;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_perfil_por_id`(
in vin_id int
)
select '1' as tipo, p.id,p.codigo,
p.nombre,
p.comentario,
p.bandera_monetaria,
p.bandera_email,
p.estado as pestado,
p.visible,
p.fec_creacion,
p.usu_creacion,
p.bandera_dashboard,
p.pant_principal,
op.opcion_id,
op.estado
from perfil p 
left join det_opc_per op on p.id = op.perfil_id
where op.perfil_id = vin_id$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_obtener_perfil_usuario`(in vin_usuario_id int)
select id,usuario_id,perfil_id from det_usu_per where usuario_id = vin_usuario_id and estado='1' and visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_optener_pantalla_principal`(
in vin_perfil int
)
select o.url 
from det_opc_per op
inner join opcion o on o.id = op.opcion_id
inner join perfil p on op.perfil_id = p.id
where p.id = vin_perfil and o.id = (select pe.pant_principal from perfil pe where pe.id = vin_perfil )
and p.visible='1' and o.visible = '1' and op.visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_perfil_cambiar_estado`(
in vin_id int,
in vin_id_per_sesion int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 if (vin_id <> vin_id_per_sesion) then
    set INSERTED_ESTADO = (select estado from perfil where id = vin_id and visible = '1');
    if INSERTED_ESTADO='1' then
        set INSERTED_ESTADO = '0';
        update perfil set estado = INSERTED_ESTADO where id = vin_id and visible='1';
        select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
        select INSERTED_ESTADO as estado_nuevo; 
    else
        set INSERTED_ESTADO = '1';
        update perfil set estado = INSERTED_ESTADO where id = vin_id and visible='1';
        select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
        end if;
        else
     SELECT '0' as vout_exito, 'No se puede cambiar el estado ,perfil en sesion' as vout_mensaje;
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seg_update_det_opc_perfil`(
    in vin_perfil_id int,
    in vin_opcion_id int,
    in vin_estado varchar(1)
)
begin
update det_opc_per op 
set op.estado = vin_estado
where op.perfil_id = vin_perfil_id 
and op.opcion_id = vin_opcion_id
and op.visible = '1';
SELECT '1' as vout_exito, 'los permisos se actualizo correctamente.' as vout_mensaje;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_serv_actualizar_servicio`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_comentario varchar(200),
    in vin_estado varchar(1),
    in vin_codigo varchar(45)
)
begin
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;

if ((select count(s.id) from servicios s where s.id!=vin_id and s.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update servicios
set descripcion = vin_descripcion,
estado = vin_estado,
comentario = vin_comentario,
codigo = vin_codigo
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'el servicio se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_serv_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from servicios where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update servicios set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update servicios set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_serv_eliminar_servicio`(
in vin_id int 
)
begin
 if ((select count(s.id) from servicios s where s.id=vin_id and s.visible='1')>0) then 
     update servicios s set s.visible = '0' where s.id = vin_id ;
     SELECT '1' as vout_exito, 'El servicio se elimino con exito' as vout_mensaje;
    else
    SELECT '0' as vout_exito, 'El Servicio que intenta eliminar no existe' as vout_mensaje;
  end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_serv_insertar_servicio`(
in vin_descripcion varchar(70),
IN vin_comentario VARCHAR(200),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int,
IN vin_codigo varchar(45)
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(s.id) FROM servicios s WHERE s.codigo =  vin_codigo and s.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO servicios (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
                 estado,
                 visible,
                 comentario,
                 codigo)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_estado,
                 vin_visible,
                 vin_comentario,vin_codigo);
                 SELECT '1' as vout_exito, 'El servicio se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_serv_listar_servicios`()
select id,descripcion,comentario,estado,codigo
from servicios
where visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_serv_obtener_servicio_por_id`(
 in vin_servicio_id int
)
select id,descripcion,
estado,
comentario,codigo
from servicios where id = vin_servicio_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_actualizar_ubicacion_tipo`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_comentario varchar(200),
    in vin_estado varchar(1)
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(tu.id) from tipo_ubicacion tu where tu.id!=vin_id and tu.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update tipo_ubicacion
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
comentario = vin_comentario
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'el tipo de ubicación se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from ubicacion where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update ubicacion set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update ubicacion set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_combo_ubicacion_tipo`()
select tu.id,tu.codigo,tu.descripcion,tu.comentario,tu.estado
from tipo_ubicacion tu where visible = '1' and estado='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_eliminar_ubicacion`(
 in vin_id int 
)
begin 
    /*if((select count(um.id) from ubicacion um where um.tipo_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    else*/
    if((select count(u.id) from ubicacion u where u.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'No existe' as vout_mensaje; 
    else 
           update ubicacion u 
           set u.visible = '0'
           where u.id = vin_id;
           SELECT '1' as vout_exito, 'La ubicación se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_eliminar_ubicacion_tipo`(
 in vin_id int 
)
begin 
    if((select count(u.id) from ubicacion u where u.tipo_ubicacion = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    elseif((select count(tu.id) from tipo_ubicacion tu where tu.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'El tipo de ubicación no existe' as vout_mensaje; 
    else 
           update tipo_ubicacion tu 
           set tu.visible = '0'
           where tu.id = vin_id;
           SELECT '1' as vout_exito, 'El tipo de ubicación se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_insertar_ubicacion`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_tipo int,
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int,
IN vin_comentario varchar(250)
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(u.id) FROM ubicacion u WHERE u.codigo =  vin_codigo and u.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO  ubicacion (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 tipo_ubicacion,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_tipo,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'La ubicacion se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_insertar_ubicacion_tipo`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_comentario VARCHAR(200),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(tu.id) FROM tipo_ubicacion tu WHERE tu.codigo =  vin_codigo and tu.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO tipo_ubicacion (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'El tipo de ubicacion se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_listar_ubicacion`()
select
u.id,u.codigo,u.estado,u.visible,u.descripcion as u_descripcion,u.comentario,u.tipo_ubicacion,
tu.descripcion as tu_descripcion
from ubicacion u
inner join tipo_ubicacion tu on u.tipo_ubicacion = tu.id
where u.visible = '1' and tu.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_listar_ubicacion_tipo`()
select tu.id,tu.codigo,tu.descripcion,tu.comentario,tu.estado
from tipo_ubicacion tu where visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_obtener_ubicacion_por_id`(
    in vin_id int
)
select id,codigo,descripcion,comentario,estado,tipo_ubicacion
from ubicacion where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_obtener_ubicacion_tipo_por_id`(
    in vin_id int
)
select id,codigo,descripcion,comentario,estado
from tipo_ubicacion where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ubi_tipo_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from tipo_ubicacion where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update tipo_ubicacion set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update tipo_ubicacion set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_actualizar_unidad`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_tipo int,
    in vin_simbolo varchar(40),
    in vin_estado varchar(1),
    in vin_factor int
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_simbolo = '-1') THEN SET vin_simbolo = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_factor = '-1') THEN SET vin_factor = null; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(um.id) from uni_medida um where um.id!=vin_id and um.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update uni_medida
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
tipo_id = vin_tipo,
simbolo = vin_simbolo,
unidad = vin_factor
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'La unidad se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_actualizar_unidad_tipo`(
    in vin_id int,
    in vin_descripcion varchar(70),
    in vin_codigo varchar(40),
    in vin_comentario varchar(200),
    in vin_estado varchar(1)
)
begin
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;

if ((select count(um.id) from tipo_uni_medida um where um.id!=vin_id and um.codigo=vin_codigo)>0) then
SELECT '0' as vout_exito, 'Código duplicado. Intente con uno diferente.' as vout_mensaje;
else
update tipo_uni_medida
set descripcion = vin_descripcion,
codigo = vin_codigo,
estado = vin_estado,
comentario = vin_comentario
where id = vin_id and visible ='1';
SELECT '1' as vout_exito, 'el tipo de unidad se actualizo satisfactoriamente' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from uni_medida where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update uni_medida set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update uni_medida set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_combo_unidad_alternativa`(
in vin_id int
)
select
um.id,um.unidad,um.codigo,um.estado,um.visible,um.descripcion as um_descripcion,um.tipo_id,um.simbolo
from uni_medida um
where um.visible = '1' and um.estado = '1' and um.id!=vin_id$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_combo_unidad_tipo`()
select tu.id,tu.codigo,tu.descripcion,tu.comentario,tu.estado
from tipo_uni_medida tu where visible = '1' and estado='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_eliminar_unidad`(
 in vin_id int 
)
begin 
    /*if((select count(um.id) from uni_medida um where um.tipo_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    else*/
    if((select count(tu.id) from uni_medida tu where tu.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'No existe' as vout_mensaje; 
    else 
           update uni_medida tu 
           set tu.visible = '0'
           where tu.id = vin_id;
           SELECT '1' as vout_exito, 'La unidad se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_eliminar_unidad_tipo`(
 in vin_id int 
)
begin 
    if((select count(um.id) from uni_medida um where um.tipo_id = vin_id)>0)then
      SELECT '0' as vout_exito, 'no se puede eliminar esta siendo utilizado' as vout_mensaje;
    elseif((select count(tu.id) from tipo_uni_medida tu where tu.id = vin_id)<=0) then
      SELECT '0' as vout_exito, 'El tipo de unidad no existe' as vout_mensaje; 
    else 
           update tipo_uni_medida tu 
           set tu.visible = '0'
           where tu.id = vin_id;
           SELECT '1' as vout_exito, 'El tipo de unidad se eliminó satisfactoriamente' as vout_mensaje;
      end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_insertar_unidad`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_tipo int,
in vin_simbolo varchar(50),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int,
IN vin_factor int
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_tipo = '-1') THEN SET vin_tipo = ''; END IF;
    IF(vin_simbolo = '') THEN SET vin_simbolo = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_factor = '-1') THEN SET vin_factor = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(um.id) FROM uni_medida um WHERE um.codigo =  vin_codigo and um.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado.Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO  uni_medida (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 tipo_id,
                 simbolo,unidad)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_tipo,
                 vin_simbolo,vin_factor);
                 SELECT '1' as vout_exito, 'La unidad se registro satisfactoriamente.' as vout_mensaje;
	END IF;
    end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_insertar_unidad_tipo`(
in vin_descripcion varchar(70),
in vin_codigo varchar(50),
IN vin_comentario VARCHAR(200),
IN vin_estado VARCHAR(1),
IN vin_visible VARCHAR(1),
IN vin_usu_creacion int
)
BEGIN

    IF(vin_descripcion = '-1') THEN SET vin_descripcion = ''; END IF;
    IF(vin_codigo = '-1') THEN SET vin_codigo = ''; END IF;
    IF(vin_comentario = '-1') THEN SET vin_comentario = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_usu_creacion = ''; END IF;

	IF((SELECT COUNT(um.id) FROM tipo_uni_medida um WHERE um.codigo =  vin_codigo and um.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Código duplicado.Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO tipo_uni_medida (
                 descripcion,
								 fec_creacion,
								 usu_creacion,
								 codigo,
                 estado,
                 visible,
                 comentario)
						 VALUES (
								 vin_descripcion,
								 now(),
								 vin_usu_creacion,
                 vin_codigo,
                 vin_estado,
                 vin_visible,
                 vin_comentario);
                 SELECT '1' as vout_exito, 'El tipo de unidad se registro satisfactoriamente.' as vout_mensaje;
	END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_listar_unidad`()
select
um.id,um.unidad,um.codigo,um.estado,um.visible,um.descripcion as um_descripcion,um.tipo_id,um.simbolo,
tm.descripcion as tm_descripcion
from uni_medida um
inner join tipo_uni_medida tm on um.tipo_id = tm.id
where um.visible = '1' and tm.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_listar_unidad_tipo`()
select tu.id,tu.codigo,tu.descripcion,tu.comentario,tu.estado
from tipo_uni_medida tu where visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_obtener_unidad_por_id`(
    in vin_id int
)
select id,codigo,unidad,descripcion,estado,simbolo,tipo_id
from uni_medida where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_obtener_unidad_tipo_por_id`(
    in vin_id int
)
select id,codigo,descripcion,comentario,estado
from tipo_uni_medida where id = vin_id and visible = '1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_uni_tipo_cambiar_estado`(
in vin_id int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
 set INSERTED_ESTADO = (select estado from tipo_uni_medida where id = vin_id and visible = '1');
 if INSERTED_ESTADO='1' then
 set INSERTED_ESTADO = '0';
 update tipo_uni_medida set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
select INSERTED_ESTADO as estado_nuevo; 
 else
  set INSERTED_ESTADO = '1';
  update tipo_uni_medida set estado = INSERTED_ESTADO where id = vin_id and visible='1';
select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usuario_listar_por_nombre`(in vin_nombre varchar(50))
select u.id,u.usuario,u.estado,u.visible,u.fec_creacion,
u.usu_creacion,p.id,p.nombres,p.ape_paterno,p.ape_materno,
p.telefono,p.celular,p.email,p.direccion,p.dir_referencia
from usuario u
inner join persona p on u.persona_id = p.id
where p.nombres like '%vin_nombre%' or p.ape_paterno like '%vin_nombre%' or p.ape_materno like '%vin_nombre%'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usu_actualizar_usuario`(
    in vin_id int,
    in vin_usu_nombre varchar(50),
    in vin_id_colaborador int,
    in vin_id_perfil int,
    in vin_estado varchar(1)
)
begin

if (select count(u.id) from usuario u where u.usuario=vin_usu_nombre and u.id!=vin_id) then
SELECT '0' as vout_exito, 'Usuario duplicado. Intente con uno diferente.' as vout_mensaje;
else
update usuario 
set persona_id = vin_id_colaborador,
usuario = vin_usu_nombre,
estado = vin_estado
where id = vin_id and visible ='1';

update det_usu_per
set perfil_id = vin_id_perfil,
estado = vin_estado
where usuario_id = vin_id and visible = '1';
SELECT '1' as vout_exito, 'El Usuario se actualizo correctamente.' as vout_mensaje;
END IF;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usu_cambiar_estado`(
in vin_id int,
in vin_id_usu_sesion int
)
begin
 DECLARE INSERTED_ESTADO INT DEFAULT 0;
if (vin_id <> vin_id_usu_sesion) then
    set INSERTED_ESTADO = (select estado from usuario where id = vin_id and visible = '1');
        if INSERTED_ESTADO='1' then
            set INSERTED_ESTADO = '0';
            update usuario set estado = INSERTED_ESTADO where id = vin_id and visible='1';
            select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo; 
            select INSERTED_ESTADO as estado_nuevo; 
        else
            set INSERTED_ESTADO = '1';
            update usuario set estado = INSERTED_ESTADO where id = vin_id and visible='1';
            select vin_id as id_estado ,INSERTED_ESTADO as estado_nuevo;
        end if;
 else
     SELECT '0' as vout_exito, 'No se puede cambiar el estado ,usuario en sesion' as vout_mensaje;
end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usu_eliminar_usuario`(
in vin_id int,
in vin_id_usu_sesion int
)
begin
 if (vin_id <> vin_id_usu_sesion) then 
     update usuario u set u.visible = '0' ,u.estado = '0' where u.id = vin_id ;
     update det_usu_per up set up.visible = '0',up.estado='0' where up.usuario_id = vin_id; 
     SELECT '1' as vout_exito, 'La  el usuario se elimino con exito' as vout_mensaje;
     else
     SELECT '0' as vout_exito, 'esta en sesion' as vout_mensaje;
  end if;
end$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usu_insertar_usuario`(
 in vin_usu_nombre varchar(50),
 in vin_id_colaborador int,
 in vin_usu_creacion int,
 in vin_estado varchar(1),
 in vin_visible varchar(1),
 in vin_clave varchar(300)
)
BEGIN
    IF(vin_usu_nombre = '-1') THEN SET vin_usu_nombre = ''; END IF;
    IF(vin_usu_creacion = '-1') THEN SET vin_estado = ''; END IF;
    IF(vin_estado = '-1') THEN SET vin_visible = ''; END IF;
    IF(vin_visible = '-1') THEN SET vin_visible = ''; END IF;

	IF((SELECT COUNT(u.id) FROM usuario u WHERE u.usuario =  vin_usu_nombre and u.visible = '1'> 0)) THEN
		SELECT '0' as vout_exito, 'Usuario duplicado. Intente con uno diferente.' as vout_mensaje;
	ELSE
		INSERT INTO usuario (
               persona_id,
               usuario,
               clave,
               estado,
               visible,
               fec_creacion,
               usu_creacion
               )
						 VALUES ( vin_id_colaborador,
                    vin_usu_nombre,
								 vin_clave,
								 vin_estado,
                 vin_visible,
								 now(),
								 vin_usu_creacion);
   SELECT LAST_INSERT_ID() as id, '1' as vout_exito, LAST_INSERT_ID() as vout_mensaje FROM usuario;
	END IF;
	
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usu_listar_usuarios`()
select dt.usuario_id,u.usuario,u.estado,u.visible,u.fec_creacion,u.clave,
u.usu_creacion,p.id,p.nombres,p.ape_paterno,p.ape_materno,concat(p.ape_paterno,' ' ,p.ape_materno) as apellidos,
p.telefono,p.celular,p.email,p.direccion,p.dir_referencia,pe.id,pe.nombre as perfil_nombre
from usuario u
inner join persona p on u.persona_id = p.id
inner join det_usu_per dt on dt.usuario_id = u.id
inner join perfil pe on dt.perfil_id = pe.id
where dt.visible = '1' and p.visible='1' and pe.visible='1' and u.visible='1'$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_usu_obtener_usuario_por_id`(
in vin_usuario_id int 
)
select  up.usuario_id,u.usuario,up.perfil_id,p.nombre,u.estado as est_usuario,up.estado as est_detalle,u.persona_id,pe.nombres,pe.ape_paterno,pe.ape_materno
from  det_usu_per up
inner join usuario u on u.id = up.usuario_id
inner join perfil p on up.perfil_id = p.id
inner join persona pe on u.persona_id = pe.id
where up.usuario_id = vin_usuario_id and
u.visible = '1' and 
up.visible = '1' and
pe.visible = '1' and 
p.visible = '1'$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `almacen`
--

CREATE TABLE IF NOT EXISTS `almacen` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `COMENTARIO` varchar(170) DEFAULT NULL,
  `DESCRIPCION` varchar(90) NOT NULL,
  `TIPO_ALMACEN_ID` int(11) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_ALMACEN_TIPO_ALMACEN1` (`TIPO_ALMACEN_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Volcado de datos para la tabla `almacen`
--

INSERT INTO `almacen` (`ID`, `CODIGO`, `COMENTARIO`, `DESCRIPCION`, `TIPO_ALMACEN_ID`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, '0001', 'almacen1', 'Almacen1', 1, '1', '0', '2015-07-17 20:01:08', 1),
(2, '0003', 'as', 'almacen 3', 3, '1', '0', '2015-07-21 20:23:01', 1),
(3, '00001', '', 'almacen 1', 1, '1', '1', '2015-07-24 13:41:13', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `area`
--

CREATE TABLE IF NOT EXISTS `area` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `AREA_ID` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_AREA_AREA1` (`AREA_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=2 ;

--
-- Volcado de datos para la tabla `area`
--

INSERT INTO `area` (`ID`, `CODIGO`, `DESCRIPCION`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`, `AREA_ID`) VALUES
(1, 'a', 'de', 'de', '1', '1', '0000-00-00 00:00:00', 1, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria`
--

CREATE TABLE IF NOT EXISTS `auditoria` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `VALOR_SISTEMA` decimal(10,2) DEFAULT NULL,
  `VALOR_REAL` decimal(10,2) DEFAULT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  `TIPO_AUDITORIA_ID` int(11) NOT NULL,
  `DESCRIPCION` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_AUDITORIA_TIPO_AUDITORIA1` (`TIPO_AUDITORIA_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bien`
--

CREATE TABLE IF NOT EXISTS `bien` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `TIPO_BIEN_ID` int(11) NOT NULL,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `CAN_MINIMA` int(11) NOT NULL COMMENT 'Cantidad mínima del bien. Una vez alcanzada, se pueden generar eventos (p.e. envío de alertas).',
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_BIEN_TIPO_BIEN1` (`TIPO_BIEN_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=3 ;

--
-- Volcado de datos para la tabla `bien`
--

INSERT INTO `bien` (`ID`, `TIPO_BIEN_ID`, `CODIGO`, `DESCRIPCION`, `CAN_MINIMA`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, 1, '0001', 'Leche', 100, 'leche', '1', '1', '2015-07-17 14:20:57', 1),
(2, 1, '0002', 'Plata', 200, 'plata', '1', '0', '2015-07-17 14:26:23', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bien_almacen`
--

CREATE TABLE IF NOT EXISTS `bien_almacen` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `BIEN_ID` int(11) NOT NULL,
  `ALMACEN_ID` int(11) NOT NULL,
  `CANTIDAD` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_BIEN_ALMACEN_BIEN1` (`BIEN_ID`),
  KEY `fk_BIEN_ALMACEN_ALMACEN1` (`ALMACEN_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `componente`
--

CREATE TABLE IF NOT EXISTS `componente` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) DEFAULT NULL,
  `CODIGO` varchar(20) DEFAULT NULL,
  `DESCRIPCION` varchar(200) DEFAULT NULL,
  `ESTADO` smallint(6) DEFAULT NULL,
  `CONTROLADOR_URL` varchar(200) DEFAULT NULL,
  `CONTROLADOR_NOMBRE` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=9 ;

--
-- Volcado de datos para la tabla `componente`
--

INSERT INTO `componente` (`ID`, `NOMBRE`, `CODIGO`, `DESCRIPCION`, `ESTADO`, `CONTROLADOR_URL`, `CONTROLADOR_NOMBRE`) VALUES
(1, 'usuario', '00001', 'usuario', 1, 'almacen/', 'UsuarioControlador'),
(2, 'perfil', '00002', 'perfil', 1, 'almacen/', 'PerfilControlador'),
(3, 'colaborador', '00003', 'colaborador', 1, 'almacen/', 'ColaboradorControlador'),
(4, 'servicios', '00004', 'servicios', 1, 'almacen/', 'ServicioControlador'),
(5, 'unidad de medida', '00005', 'unidad de medida', 1, 'almacen/', 'UnidadControlador'),
(6, 'Equivalencia entre unidades de mediad', '00006', 'Equivalenica de unidades ', 1, 'almacen/', 'EquivalenciaControlador'),
(7, 'ubicacion', '00007', 'Ubicacion', 1, 'almacen/', 'UbicacionControlador'),
(8, 'almacen', '00008', 'Almacen', 1, 'almacen/', 'AlmacenControlador');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `det_int_ordbien`
--

CREATE TABLE IF NOT EXISTS `det_int_ordbien` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `INTERNAMIENTO_ID` int(11) NOT NULL,
  `DET_ORD_BIE_ID` int(11) NOT NULL,
  `INT_BIEN_CANTIDAD` int(11) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_DET_INT_ORDBIEN_INTERNAMIENTO1` (`INTERNAMIENTO_ID`),
  KEY `fk_DET_INT_ORDBIEN_DET_ORD_BIE1` (`DET_ORD_BIE_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `det_kar_bie`
--

CREATE TABLE IF NOT EXISTS `det_kar_bie` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `KARDEX_ID` int(11) NOT NULL,
  `BIEN_ID` int(11) NOT NULL,
  `BIEN_CANTIDAD` int(11) NOT NULL COMMENT 'Cantidad total de los bienes en existencia.',
  `BIEN_VAL_MONETARIO` float NOT NULL COMMENT 'Valor total monetario de los bienes en existencia.',
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_DET_KAR_BIE_KARDEX1` (`KARDEX_ID`),
  KEY `fk_DET_KAR_BIE_BIEN1` (`BIEN_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `det_mov_bie`
--

CREATE TABLE IF NOT EXISTS `det_mov_bie` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `MOVIMIENTO_ID` int(11) NOT NULL,
  `BIEN_ID` int(11) NOT NULL,
  `UNI_MEDIDA_ID` int(11) NOT NULL,
  `BIEN_CANTIDAD` int(11) NOT NULL,
  `BIEN_VAL_MONETARIO` float NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL COMMENT 'Valor monetario del bien.',
  PRIMARY KEY (`ID`),
  KEY `fk_DET_ORD_BIE_BIEN1` (`BIEN_ID`),
  KEY `fk_DET_BIE_ORD_UNI_MEDIDA1` (`UNI_MEDIDA_ID`),
  KEY `fk_DET_ORD_BIE_MOVIMIENTO1` (`MOVIMIENTO_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `det_opc_per`
--

CREATE TABLE IF NOT EXISTS `det_opc_per` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `PERFIL_ID` int(11) NOT NULL,
  `OPCION_ID` int(11) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_DET_OPC_PER_OPCION1` (`OPCION_ID`),
  KEY `fk_DET_OPC_PER_PERFIL1` (`PERFIL_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=1240 ;

--
-- Volcado de datos para la tabla `det_opc_per`
--

INSERT INTO `det_opc_per` (`ID`, `PERFIL_ID`, `OPCION_ID`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, 1, 4, '1', '1', '2015-07-02 19:16:38', 1),
(2, 1, 5, '1', '1', '2015-07-02 19:16:38', 1),
(3, 1, 8, '1', '1', '2015-07-02 19:16:38', 1),
(5, 1, 11, '1', '1', '2015-07-02 19:16:38', 1),
(624, 1, 6, '1', '1', '2015-07-02 19:16:38', 1),
(642, 1, 9, '1', '1', '2015-07-08 18:07:42', 1),
(643, 1, 11, '1', '1', '2015-07-08 18:07:42', 1),
(644, 1, 12, '1', '1', '2015-07-08 18:07:42', 1),
(645, 1, 14, '1', '1', '2015-07-08 18:08:08', 1),
(646, 1, 16, '1', '1', '2015-07-20 21:56:17', 1),
(647, 1, 17, '1', '1', '2015-07-08 18:07:42', 1),
(648, 1, 18, '1', '1', '2015-07-09 16:43:16', 1),
(649, 1, 19, '1', '1', '2015-07-10 14:27:35', 1),
(659, 1, 20, '1', '1', '2015-07-13 13:32:40', 1),
(1145, 1, 21, '1', '1', '2015-07-13 13:32:40', 1),
(1158, 1, 22, '1', '1', '2015-07-13 13:32:40', 1),
(1159, 1, 23, '1', '1', '2015-07-13 13:32:40', 1),
(1160, 1, 24, '1', '1', '2015-07-13 13:32:40', 1),
(1221, 1, 27, '1', '1', '2015-07-20 22:02:45', 1),
(1222, 1, 28, '1', '1', '2015-07-20 22:02:45', 1),
(1223, 2, 5, '1', '1', '2015-07-23 21:19:42', 1),
(1224, 2, 6, '1', '1', '2015-07-23 21:19:42', 1),
(1225, 2, 17, '1', '1', '2015-07-23 21:19:42', 1),
(1226, 2, 9, '1', '1', '2015-07-23 21:19:42', 1),
(1227, 2, 19, '1', '1', '2015-07-23 21:19:42', 1),
(1228, 2, 18, '0', '1', '2015-07-23 21:19:42', 1),
(1229, 2, 20, '0', '1', '2015-07-23 21:19:42', 1),
(1230, 2, 21, '0', '1', '2015-07-23 21:19:42', 1),
(1231, 2, 22, '0', '1', '2015-07-23 21:19:42', 1),
(1232, 2, 23, '0', '1', '2015-07-23 21:19:42', 1),
(1233, 2, 24, '0', '1', '2015-07-23 21:19:42', 1),
(1234, 2, 11, '0', '1', '2015-07-23 21:19:42', 1),
(1235, 2, 12, '0', '1', '2015-07-23 21:19:42', 1),
(1236, 2, 14, '0', '1', '2015-07-23 21:19:42', 1),
(1237, 2, 16, '0', '1', '2015-07-23 21:19:42', 1),
(1238, 2, 27, '0', '1', '2015-07-23 21:19:42', 1),
(1239, 2, 28, '0', '1', '2015-07-23 21:19:42', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `det_ubi_bie`
--

CREATE TABLE IF NOT EXISTS `det_ubi_bie` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `UBICACION_ID` int(11) NOT NULL,
  `BIEN_ID` int(11) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `ALMACEN_ID` int(11) NOT NULL,
  `LOCACION_ID` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_DET_UBI_BIE_UBICACION1` (`UBICACION_ID`),
  KEY `fk_DET_UBI_BIE_BIEN1` (`BIEN_ID`),
  KEY `fk_DET_UBI_BIE_ALMACEN1` (`ALMACEN_ID`),
  KEY `fk_DET_UBI_BIE_LOCACION1` (`LOCACION_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `det_usu_per`
--

CREATE TABLE IF NOT EXISTS `det_usu_per` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `USUARIO_ID` int(11) NOT NULL,
  `PERFIL_ID` int(11) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_DET_PER_USU_PERFIL1` (`PERFIL_ID`),
  KEY `fk_DET_PER_USU_USUARIO1` (`USUARIO_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=8 ;

--
-- Volcado de datos para la tabla `det_usu_per`
--

INSERT INTO `det_usu_per` (`ID`, `USUARIO_ID`, `PERFIL_ID`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, 1, 1, '1', '1', '2015-07-23 17:18:33', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empresa`
--

CREATE TABLE IF NOT EXISTS `empresa` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `RUC` varchar(45) DEFAULT NULL,
  `RAZON_SOCIAL` varchar(100) DEFAULT NULL,
  `EMAIL` varchar(60) DEFAULT NULL,
  `ESTADO` varchar(1) DEFAULT NULL,
  `VISIBLE` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Volcado de datos para la tabla `empresa`
--

INSERT INTO `empresa` (`ID`, `RUC`, `RAZON_SOCIAL`, `EMAIL`, `ESTADO`, `VISIBLE`) VALUES
(1, '11000000145', 'Hermanos Gómez y Ripoldi S.R.L', 'hg_hermanos@hotmail.com', '1', '1'),
(2, '11000000185', 'Alfarrico S.A.', 'alfaro_12@hotmail.com', '1', '1'),
(3, '11000000186', 'imagina E.I.R.L', 'imaginaperu@hotmail.com', '1', '1');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `internamiento`
--

CREATE TABLE IF NOT EXISTS `internamiento` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ORDEN_COMPRA_ID` int(11) NOT NULL,
  `IND_DISCREPANCIA` varchar(1) NOT NULL,
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_INTERNAMIENTO_ORDEN_COMPRA1` (`ORDEN_COMPRA_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `kardex`
--

CREATE TABLE IF NOT EXISTS `kardex` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `locacion`
--

CREATE TABLE IF NOT EXISTS `locacion` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `SECCIONES` varchar(45) DEFAULT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  `UBICACION_ID` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_LOCACION_UBICACION1` (`UBICACION_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `log_acceso`
--

CREATE TABLE IF NOT EXISTS `log_acceso` (
  `ID` int(11) NOT NULL,
  `USUARIO_ID` int(11) NOT NULL,
  `IP` varchar(45) NOT NULL,
  `NAVEGADOR` varchar(45) DEFAULT NULL,
  `FEC_ACCESO` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `FEC_SALIDA` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_LOG_ACCESO_USUARIO1` (`USUARIO_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `log_operacion`
--

CREATE TABLE IF NOT EXISTS `log_operacion` (
  `ID` int(11) NOT NULL,
  `LOG_ACCESO_ID` int(11) NOT NULL,
  `ENTIDAD` varchar(500) NOT NULL,
  `OPERACION` varchar(500) NOT NULL,
  `VAL_ANTERIOR` varchar(500) DEFAULT NULL,
  `VAL_NUEVO` varchar(500) DEFAULT NULL,
  `FEC_OPERACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `fk_LOG_OPERACION_LOG_ACCESO1` (`LOG_ACCESO_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimiento`
--

CREATE TABLE IF NOT EXISTS `movimiento` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `TIPO_MOVIMIENTO_ID` int(11) NOT NULL,
  `ORDEN_COMPRA_ID` int(11) DEFAULT NULL COMMENT 'Si es un movimiento de entrada, tiene orden de compra.',
  `PERSONA_ID` int(11) NOT NULL COMMENT 'Persona que envía la orden de compra, o; persona a la que se le están entregando los bienes que salen.',
  `CODIGO` varchar(45) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `ALMACEN_ID` int(11) NOT NULL,
  `FEC_ENTREGA` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_MOVIMIENTO_TIPO_MOVIMIENTO1` (`TIPO_MOVIMIENTO_ID`),
  KEY `fk_MOVIMIENTO_ORDEN_COMPRA1` (`ORDEN_COMPRA_ID`),
  KEY `fk_MOVIMIENTO_PERSONA1` (`PERSONA_ID`),
  KEY `fk_MOVIMIENTO_ALMACEN1` (`ALMACEN_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `opcion`
--

CREATE TABLE IF NOT EXISTS `opcion` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `OPCION_ID_PREDECESOR` int(11) DEFAULT NULL,
  `NOMBRE` varchar(50) DEFAULT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `URL` varchar(500) DEFAULT NULL,
  `ORDEN` int(11) NOT NULL,
  `IND_TIENE_HIJO` varchar(1) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `ICONO` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_OPCION_OPCION1` (`OPCION_ID_PREDECESOR`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=29 ;

--
-- Volcado de datos para la tabla `opcion`
--

INSERT INTO `opcion` (`ID`, `OPCION_ID_PREDECESOR`, `NOMBRE`, `DESCRIPCION`, `URL`, `ORDEN`, `IND_TIENE_HIJO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`, `ICONO`) VALUES
(1, NULL, 'Seguridad', 'Seguridad', '', 2, '1', '1', '1', '2015-07-20 22:13:26', 1, 'fa fa-user-secret'),
(4, 1, 'Personas', 'Personas', 'vistas/com/usuario/usuario_listar.php', 1, '0', '0', '0', '2015-06-24 22:31:55', 1, NULL),
(5, 1, 'Usuarios', 'Usuarios', 'vistas/com/usuario/usuario_listar.php', 2, '0', '1', '1', '2015-06-24 22:33:11', 1, NULL),
(6, 1, 'Perfiles', 'Perfiles', 'vistas/com/perfil/perfil_listar.php', 3, '0', '1', '1', '2015-06-26 17:25:49', 1, NULL),
(7, NULL, 'Administracion', 'Administracion', 'com/persona/administracion.php', 1, '1', '1', '1', '2015-07-20 22:06:27', 1, 'ion-settings'),
(8, 7, 'Bienes', 'Bienes', 'com/bien/bien.php', 2, '0', '1', '0', '2015-07-13 13:02:46', 1, NULL),
(9, 7, 'Tipo de Unidades', 'Tipo de Unidades', 'vistas/com/unidad/unidad_tipo_listar.php', 3, '0', '1', '1', '2015-07-10 14:24:19', 1, NULL),
(10, NULL, 'Control de Internamiento', 'Control de Internamiento', 'com/area/area.php', 3, '1', '1', '1', '2015-07-20 22:13:50', 1, 'fa fa-cart-plus'),
(11, 10, 'Orden Compra', 'Orden Compra', 'com/area/area.php', 1, '0', '1', '1', '2015-06-21 14:03:51', 1, NULL),
(12, 10, 'Internamiento', 'Internamiento', 'com/area/area.php', 2, '0', '1', '1', '2015-06-21 14:03:51', 1, NULL),
(13, NULL, 'Control de Almacenamiento', 'Control de Almacenamiento', 'com/area/area.php', 5, '1', '1', '1', '2015-07-20 22:06:27', 1, 'ion-cube'),
(14, 13, 'Kardex', 'Kardex', 'com/area/area.php', 1, '0', '1', '1', '2015-06-21 14:22:32', 1, NULL),
(15, NULL, 'Control de Distribucion', 'Control de Distribucion', 'com/area/area.php', 4, '1', '1', '1', '2015-07-20 22:14:09', 1, 'fa fa-arrows-alt'),
(16, 15, 'Distribucion', 'Distribucion', 'com/area/area.php', 1, '0', '1', '1', '2015-06-21 14:25:22', 1, NULL),
(17, 7, 'Colaboradores', 'Colaboradores', 'vistas/com/colaborador/colaborador_listar.php', 1, '0', '1', '1', '2015-07-06 17:53:44', 1, NULL),
(18, 7, 'Servicios', 'Servicios', 'vistas/com/servicio/servicio_listar.php', 5, '0', '1', '1', '2015-07-10 14:25:57', 1, NULL),
(19, 7, 'Unidades', 'Unidades', 'vistas/com/unidad/unidad_listar.php', 4, '0', '1', '1', '2015-07-09 16:45:08', 1, NULL),
(20, 7, 'Equivalencia de Unidades', 'Equivalencia de Unidades', 'vistas/com/unidad/equivalencia_listar.php', 6, '0', '1', '1', '2015-07-09 16:45:08', 1, NULL),
(21, 7, 'Tipo de Ubicación', 'Tipo de Ubicación', 'vistas/com/ubicacion/ubicacion_tipo_listar.php', 7, '0', '1', '1', '2015-07-17 22:10:00', 1, NULL),
(22, 7, 'Ubicación', 'Ubicacion', 'vistas/com/ubicacion/ubicacion_listar.php', 8, '0', '1', '1', '2015-07-17 22:10:26', 1, NULL),
(23, 7, 'Tipo de Almacen', 'Tipo de Almacen', 'vistas/com/almacen/almacen_tipo_listar.php', 9, '0', '1', '1', '2015-07-17 15:55:02', 1, NULL),
(24, 7, 'Almacen', 'Almacen', 'vistas/com/almacen/almacen_listar.php', 10, '0', '1', '1', '2015-07-17 15:55:02', 1, NULL),
(25, NULL, 'Reportes', 'Reportes', 'vistas/com/almacen/almacen_listar.php', 7, '1', '1', '1', '2015-07-20 22:14:09', 1, 'fa fa-file-text'),
(26, NULL, 'Dashboard', 'Dashboard', 'vistas/com/almacen/almacen_listar.php', 6, '1', '1', '1', '2015-07-20 22:06:27', 1, 'ion-pie-graph'),
(27, 25, 'Reporte', 'Reporte', 'vistas/com/almacen/almacen_listar.php', 1, '0', '1', '1', '2015-07-17 15:55:02', 1, NULL),
(28, 26, 'Dashboard', 'Dashboard', 'vistas/com/almacen/almacen_listar.php', 1, '0', '1', '1', '2015-07-17 15:55:02', 1, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `orden_compra`
--

CREATE TABLE IF NOT EXISTS `orden_compra` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `FEC_ORDEN_COMPRA` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de la orden de compra.',
  `FEC_TEN_INTERNAMIENTO` timestamp NULL DEFAULT NULL COMMENT 'Fecha tentativa de internamiento de bienes.',
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `USU_CREACION` int(11) NOT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ord_documento`
--

CREATE TABLE IF NOT EXISTS `ord_documento` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ORDEN_COMPRA_ID` int(11) NOT NULL,
  `DOCUMENTO` blob NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_ORD_DOCUMENTO_ORDEN_COMPRA1` (`ORDEN_COMPRA_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil`
--

CREATE TABLE IF NOT EXISTS `perfil` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `NOMBRE` varchar(50) DEFAULT NULL,
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `BANDERA_MONETARIA` varchar(1) DEFAULT NULL,
  `BANDERA_EMAIL` varchar(1) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `BANDERA_DASHBOARD` varchar(1) DEFAULT NULL,
  `PANT_PRINCIPAL` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=3 ;

--
-- Volcado de datos para la tabla `perfil`
--

INSERT INTO `perfil` (`ID`, `CODIGO`, `NOMBRE`, `COMENTARIO`, `BANDERA_MONETARIA`, `BANDERA_EMAIL`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`, `BANDERA_DASHBOARD`, `PANT_PRINCIPAL`) VALUES
(1, '0001', 'Administrador', 'santiago', '1', '1', '1', '1', '2015-07-23 21:56:04', 1, '1', 6),
(2, '0002', 'Colaborador', 'Colaborador', '1', '0', '1', '1', '2015-07-24 13:21:37', 1, '1', 19);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil_empresa`
--

CREATE TABLE IF NOT EXISTS `perfil_empresa` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `PERFIL_ID` int(11) NOT NULL,
  `EMPRESA_ID` int(11) NOT NULL,
  `ESTADO` varchar(1) DEFAULT NULL,
  `VISIBLE` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `EMPRESA_ID` (`EMPRESA_ID`),
  KEY `EMPRESA_ID_2` (`EMPRESA_ID`),
  KEY `PERFIL_ID` (`PERFIL_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=67 ;

--
-- Volcado de datos para la tabla `perfil_empresa`
--

INSERT INTO `perfil_empresa` (`ID`, `PERFIL_ID`, `EMPRESA_ID`, `ESTADO`, `VISIBLE`) VALUES
(61, 1, 1, '1', '1'),
(62, 1, 2, '0', '1'),
(63, 1, 3, '1', '1'),
(64, 2, 1, '0', '1'),
(65, 2, 2, '1', '1'),
(66, 2, 3, '1', '1');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `persona`
--

CREATE TABLE IF NOT EXISTS `persona` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `DNI` varchar(15) NOT NULL,
  `NOMBRES` varchar(90) NOT NULL,
  `APE_PATERNO` varchar(45) NOT NULL,
  `APE_MATERNO` varchar(45) NOT NULL,
  `TELEFONO` varchar(15) DEFAULT NULL,
  `CELULAR` varchar(15) DEFAULT NULL,
  `EMAIL` varchar(500) DEFAULT NULL,
  `DIRECCION` varchar(90) DEFAULT NULL,
  `DIR_REFERENCIA` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `AREA_ID` int(11) DEFAULT NULL,
  `IMAGEN` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_PERSONA_AREA1` (`AREA_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=29 ;

--
-- Volcado de datos para la tabla `persona`
--

INSERT INTO `persona` (`ID`, `DNI`, `NOMBRES`, `APE_PATERNO`, `APE_MATERNO`, `TELEFONO`, `CELULAR`, `EMAIL`, `DIRECCION`, `DIR_REFERENCIA`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`, `AREA_ID`, `IMAGEN`) VALUES
(1, '14785236', 'Jhonatan', 'santiago', 'cueva', '', '', 'jhonan_26_7@hotmail.com', 'paijan', '', '1', '1', '2015-07-20 19:56:50', 1, 1, '14785236-15-07-2015.jpg'),
(28, '12345678', 'omar', 'santiago', 'cueva', '', '', 'jsantiago@imaginatecperu.com', '', '', '1', '1', '2015-07-24 13:39:59', 1, NULL, '');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios`
--

CREATE TABLE IF NOT EXISTS `servicios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `COMENTARIO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(300) DEFAULT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  `ESTADO` varchar(1) DEFAULT NULL,
  `VISIBLE` varchar(1) DEFAULT NULL,
  `CODIGO` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=16 ;

--
-- Volcado de datos para la tabla `servicios`
--

INSERT INTO `servicios` (`ID`, `COMENTARIO`, `DESCRIPCION`, `FEC_CREACION`, `USU_CREACION`, `ESTADO`, `VISIBLE`, `CODIGO`) VALUES
(13, 'compras', 'compras', '2015-07-21 15:13:32', 1, '1', '1', '00002'),
(14, 'servicio', 'servicio', '2015-07-21 15:29:59', 1, '1', '0', '000077'),
(15, 'asd', 'dsadasd', '2015-07-21 16:28:17', 1, '1', '0', '214234');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesion`
--

CREATE TABLE IF NOT EXISTS `sesion` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(250) NOT NULL,
  `FEC_INICIO` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `FEC_FIN` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `USUARIO_ID` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=288 ;

--
-- Volcado de datos para la tabla `sesion`
--

INSERT INTO `sesion` (`ID`, `CODIGO`, `FEC_INICIO`, `FEC_FIN`, `USUARIO_ID`) VALUES
(16, '1', '2015-06-18 22:39:51', '2015-06-18 22:39:55', 1),
(15, '1', '2015-06-18 22:38:58', '0000-00-00 00:00:00', 1),
(14, '4', '2015-06-18 21:15:36', '2015-06-18 20:14:36', 1),
(13, '1', '2015-06-18 20:58:26', '2015-06-18 20:58:26', 1),
(12, '1', '2015-06-18 20:57:03', '2015-06-18 20:57:03', 1),
(11, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 1),
(10, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 1),
(17, '1', '2015-06-18 22:41:05', '0000-00-00 00:00:00', 1),
(18, '1', '2015-06-18 22:42:45', '0000-00-00 00:00:00', 1),
(19, '1', '2015-06-18 22:43:45', '0000-00-00 00:00:00', 1),
(20, '1', '2015-06-18 22:45:27', '0000-00-00 00:00:00', 1),
(21, '1', '2015-06-19 13:36:07', '0000-00-00 00:00:00', 1),
(22, '1', '2015-06-19 13:38:54', '0000-00-00 00:00:00', 1),
(23, '1', '2015-06-19 13:47:37', '0000-00-00 00:00:00', 1),
(24, '1', '2015-06-19 13:49:44', '0000-00-00 00:00:00', 1),
(25, '1', '2015-06-19 13:51:32', '0000-00-00 00:00:00', 1),
(26, '1', '2015-06-19 13:53:49', '0000-00-00 00:00:00', 1),
(27, '1', '2015-06-19 13:58:03', '0000-00-00 00:00:00', 1),
(28, '1', '2015-06-19 14:03:52', '0000-00-00 00:00:00', 1),
(29, '1', '2015-06-19 14:06:35', '2015-06-19 14:08:35', 1),
(30, '1', '2015-06-19 14:10:17', '0000-00-00 00:00:00', 1),
(31, '1', '2015-06-19 14:12:20', '0000-00-00 00:00:00', 1),
(32, '1', '2015-06-19 14:14:22', '0000-00-00 00:00:00', 1),
(33, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', -1),
(34, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 15),
(35, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 15),
(36, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 15),
(37, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 15),
(38, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 2015),
(39, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 2015),
(40, '1', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 2015),
(41, '1', '2015-06-19 13:51:32', '0000-00-00 00:00:00', 1),
(42, '1', '2015-06-19 15:35:21', '0000-00-00 00:00:00', 1),
(43, '1', '2015-06-19 15:37:52', '0000-00-00 00:00:00', 1),
(44, '1', '2015-06-19 15:39:35', '0000-00-00 00:00:00', 1),
(45, '1', '2015-06-19 15:40:38', '0000-00-00 00:00:00', 1),
(46, '1', '2015-06-19 15:42:26', '0000-00-00 00:00:00', 1),
(47, '4444', '2015-06-19 15:43:57', '0000-00-00 00:00:00', 1),
(48, '55', '2015-06-19 15:44:45', '0000-00-00 00:00:00', 1),
(49, '55', '2015-06-19 15:50:03', '0000-00-00 00:00:00', 1),
(50, '55', '2015-06-19 15:51:40', '0000-00-00 00:00:00', 1),
(51, '1', '2015-06-19 15:52:40', '0000-00-00 00:00:00', 1),
(52, '1', '2015-06-19 15:55:53', '0000-00-00 00:00:00', 1),
(53, '1', '2015-06-19 15:59:48', '2015-06-19 16:00:18', 1),
(54, '1', '2015-06-19 16:05:50', '2015-06-19 16:06:04', 1),
(55, '1', '2015-06-19 16:15:47', '2015-06-19 16:35:24', 1),
(56, 'jhonan', '2015-06-19 16:35:34', '2015-06-19 16:41:30', 1),
(57, 'jhonan', '2015-06-19 16:41:38', '2015-06-19 16:42:21', 1),
(58, 'jhonan', '2015-06-19 16:43:58', '0000-00-00 00:00:00', 1),
(59, 'jhonan', '2015-06-19 18:53:24', '0000-00-00 00:00:00', 1),
(60, 'jhonan', '2015-06-19 18:58:13', '2015-06-19 19:08:39', 1),
(61, 'jhonan', '2015-06-19 19:08:47', '0000-00-00 00:00:00', 1),
(62, 'jhonan', '2015-06-19 20:26:23', '2015-06-19 20:38:06', 1),
(63, 'jhonan', '2015-06-19 20:39:08', '2015-06-19 20:39:12', 1),
(64, 'sa', '2015-06-19 20:39:57', '2015-06-19 20:40:01', 2),
(65, 'jhonan', '2015-06-19 20:40:10', '2015-06-19 22:19:58', 1),
(66, 'jhonan', '2015-06-19 22:20:07', '2015-06-19 22:20:40', 1),
(67, 'jhonan', '2015-06-19 22:21:21', '2015-06-19 22:44:48', 1),
(68, 'jhonan', '2015-06-19 22:46:41', '0000-00-00 00:00:00', 1),
(69, 'jhonan', '2015-06-20 11:12:31', '2015-06-20 08:42:28', 1),
(70, 'jhonan', '2015-06-20 15:42:37', '2015-06-20 08:42:42', 1),
(71, 'sa', '2015-06-20 15:42:53', '2015-06-20 08:43:01', 2),
(72, 'jhonan', '2015-06-20 15:43:51', '2015-06-20 08:47:21', 1),
(73, 'jhonan', '2015-06-20 15:47:31', '2015-06-20 08:56:03', 1),
(74, 'sa', '2015-06-20 15:56:10', '0000-00-00 00:00:00', 2),
(75, 'jhonan', '2015-06-21 00:51:10', '2015-06-20 17:51:15', 1),
(76, 'jhonan', '2015-06-21 00:51:37', '2015-06-20 17:51:41', 1),
(77, 'jhonan', '2015-06-21 00:53:13', '2015-06-20 17:53:18', 1),
(78, 'jhonan', '2015-06-21 01:00:12', '2015-06-20 18:00:27', 1),
(79, 'jhonan', '2015-06-21 03:41:49', '2015-06-20 20:55:01', 1),
(80, 'jhonan', '2015-06-21 04:03:44', '2015-06-20 21:04:54', 1),
(81, 'jhonan', '2015-06-21 04:05:07', '2015-06-20 21:09:25', 1),
(82, 'jhonan', '2015-06-21 04:09:33', '2015-06-20 21:10:15', 1),
(83, 'jhonan', '2015-06-21 04:10:22', '2015-06-20 21:28:26', 1),
(84, 'jhonan', '2015-06-21 04:28:36', '0000-00-00 00:00:00', 1),
(85, 'jhonan', '2015-06-21 07:44:24', '2015-06-21 00:49:52', 1),
(86, 'sa', '2015-06-21 07:49:57', '2015-06-21 00:58:10', 2),
(87, 'jhonan', '2015-06-21 07:58:16', '2015-06-21 01:03:29', 1),
(88, 'jhonan', '2015-06-21 08:03:35', '2015-06-21 01:19:17', 1),
(89, 'jhonan', '2015-06-21 08:19:27', '0000-00-00 00:00:00', 1),
(90, 'jhonan', '2015-06-21 21:01:03', '2015-06-21 14:14:20', 1),
(91, 'jhonan', '2015-06-21 21:14:28', '0000-00-00 00:00:00', 1),
(92, 'jhonan', '2015-06-22 05:53:04', '2015-06-21 23:10:45', 1),
(93, 'jhonan', '2015-06-22 06:13:11', '2015-06-21 23:19:34', 1),
(94, 'jhonan', '2015-06-22 06:19:42', '2015-06-21 23:19:50', 1),
(95, 'jhonan', '2015-06-22 06:20:41', '2015-06-21 23:21:39', 1),
(96, 'jhonan', '2015-06-22 06:21:44', '2015-06-21 23:28:19', 1),
(97, 'sa', '2015-06-22 06:29:10', '2015-06-21 23:29:20', 2),
(98, 'jhonan', '2015-06-22 06:29:27', '2015-06-21 23:31:38', 1),
(99, 'jhonan', '2015-06-22 06:31:44', '2015-06-21 23:37:05', 1),
(100, 'jhonan', '2015-06-22 06:40:19', '2015-06-21 23:56:57', 1),
(101, 'sa', '2015-06-22 06:57:02', '0000-00-00 00:00:00', 2),
(102, 'jhonan', '2015-06-22 17:51:39', '0000-00-00 00:00:00', 1),
(103, 'jhonan', '2015-06-22 20:51:15', '0000-00-00 00:00:00', 1),
(104, 'jhonan', '2015-06-22 20:53:00', '0000-00-00 00:00:00', 1),
(105, 'jhonan', '2015-06-22 20:55:20', '0000-00-00 00:00:00', 1),
(106, 'jhonan', '2015-06-22 20:55:58', '0000-00-00 00:00:00', 1),
(107, 'jhonan', '2015-06-22 20:56:17', '0000-00-00 00:00:00', 1),
(108, 'jhonan', '2015-06-22 20:57:57', '0000-00-00 00:00:00', 1),
(109, 'jhonan', '2015-06-22 20:59:16', '2015-06-22 13:59:28', 1),
(110, 'jhonan', '2015-06-22 20:59:44', '0000-00-00 00:00:00', 1),
(111, 'jhonan', '2015-06-22 21:01:56', '2015-06-22 14:14:08', 1),
(112, 'jhonan', '2015-06-22 21:15:33', '0000-00-00 00:00:00', 1),
(113, 'jhonan', '2015-06-22 21:19:07', '0000-00-00 00:00:00', 1),
(114, 'jhonan', '2015-06-22 21:20:37', '2015-06-22 14:20:47', 1),
(115, 'jhonan', '2015-06-22 21:22:11', '2015-06-22 14:26:00', 1),
(116, 'jhonan', '2015-06-22 21:26:16', '2015-06-22 14:29:09', 1),
(117, 'jhonan', '2015-06-22 21:29:54', '0000-00-00 00:00:00', 1),
(118, 'jhonan', '2015-06-22 21:31:29', '0000-00-00 00:00:00', 1),
(119, 'jhonan', '2015-06-22 21:31:51', '2015-06-22 14:31:59', 1),
(120, 'jhonan', '2015-06-22 21:32:15', '0000-00-00 00:00:00', 1),
(121, 'jhonan', '2015-06-22 21:33:44', '2015-06-22 14:36:00', 1),
(122, 'jhonan', '2015-06-22 21:36:26', '2015-06-22 14:37:34', 1),
(123, 'jhonan', '2015-06-22 21:37:49', '2015-06-22 14:46:55', 1),
(124, 'jhonan', '2015-06-22 21:47:01', '2015-06-22 14:48:15', 1),
(125, 'jhonan', '2015-06-22 21:48:24', '2015-06-22 14:50:39', 1),
(126, 'jhonan', '2015-06-22 21:50:46', '2015-06-22 14:53:44', 1),
(127, 'jhonan', '2015-06-22 21:53:51', '2015-06-22 14:57:28', 1),
(128, 'jhonan', '2015-06-22 21:57:34', '2015-06-22 15:07:50', 1),
(129, 'jhonan', '2015-06-22 22:07:59', '2015-06-22 15:15:35', 1),
(130, 'jhonan', '2015-06-22 22:16:26', '2015-06-22 15:22:21', 1),
(131, 'jhonan', '2015-06-22 22:22:27', '2015-06-22 15:23:17', 1),
(132, 'jhonan', '2015-06-22 22:23:32', '2015-06-22 15:23:38', 1),
(133, 'jhonan', '2015-06-22 22:29:15', '2015-06-22 15:59:34', 1),
(134, 'sa', '2015-06-22 22:59:38', '2015-06-22 16:02:40', 2),
(135, 'jhonan', '2015-06-22 23:02:47', '2015-06-22 16:06:52', 1),
(136, 'jhonan', '2015-06-22 23:06:59', '2015-06-22 16:19:34', 1),
(137, 'jhonan', '2015-06-22 23:20:11', '2015-06-22 16:21:33', 1),
(138, 'jhonan', '2015-06-22 23:24:56', '2015-06-22 16:31:02', 1),
(139, 'jhonan', '2015-06-22 23:31:14', '2015-06-22 16:36:03', 1),
(140, 'jhonan', '2015-06-22 23:41:08', '2015-06-22 16:48:24', 1),
(141, 'jhonan', '2015-06-22 23:48:32', '2015-06-22 16:50:14', 1),
(142, 'jhonan', '2015-06-23 00:04:18', '2015-06-22 17:04:25', 1),
(143, 'jhonan', '2015-06-23 00:04:31', '2015-06-22 17:36:26', 1),
(144, 'sa', '2015-06-23 00:36:32', '2015-06-22 17:49:47', 2),
(145, 'jhonan', '2015-06-23 00:49:53', '2015-06-22 19:16:50', 1),
(146, 'jhonan', '2015-06-23 02:16:55', '2015-06-22 21:22:36', 1),
(147, 'jhonan', '2015-06-23 04:26:00', '2015-06-22 22:27:13', 1),
(148, 'jhonan', '2015-06-23 06:16:57', '2015-06-22 23:20:49', 1),
(149, 'jhonan', '2015-06-23 20:18:23', '2015-06-23 13:29:19', 1),
(150, 'jhonan', '2015-06-23 20:33:03', '2015-06-23 13:52:29', 1),
(151, 'jhonan', '2015-06-23 20:59:53', '0000-00-00 00:00:00', 1),
(152, 'jhonan', '2015-06-23 21:03:25', '2015-06-23 14:14:06', 1),
(153, 'sa', '2015-06-23 21:14:11', '2015-06-23 14:15:41', 2),
(154, 'jhonan', '2015-06-23 21:15:47', '2015-06-23 14:15:52', 1),
(155, 'sa', '2015-06-23 21:15:55', '2015-06-23 14:16:00', 2),
(156, 'jhonan', '2015-06-23 21:16:04', '2015-06-23 14:24:03', 1),
(157, 'sa', '2015-06-23 21:24:11', '2015-06-23 14:32:55', 2),
(158, 'sa', '2015-06-23 21:32:59', '2015-06-23 14:33:44', 2),
(159, 'jhonan', '2015-06-23 21:33:48', '2015-06-23 14:44:58', 1),
(160, 'sa', '2015-06-23 21:45:03', '2015-06-23 14:49:59', 2),
(161, 'jhonan', '2015-06-23 21:50:06', '2015-06-23 14:58:10', 1),
(162, 'jhonan', '2015-06-23 22:06:02', '0000-00-00 00:00:00', 1),
(163, 'jhonan', '2015-06-23 22:14:02', '2015-06-23 15:14:07', 1),
(164, 'jhonan', '2015-06-23 22:17:14', '2015-06-23 15:17:48', 1),
(165, 'sa', '2015-06-23 22:17:52', '2015-06-23 15:23:19', 2),
(166, 'jhonan', '2015-06-23 22:23:50', '2015-06-23 15:23:57', 1),
(167, 'jhonan', '2015-06-23 22:24:36', '2015-06-23 15:24:40', 1),
(168, 'jhonan', '2015-06-23 22:25:00', '2015-06-23 15:25:04', 1),
(169, 'jhonan', '2015-06-23 22:25:42', '2015-06-23 16:45:20', 1),
(170, 'jhonan', '2015-06-23 23:45:25', '2015-06-23 17:55:25', 1),
(171, 'jhonan', '2015-06-24 01:05:49', '2015-06-23 18:07:00', 1),
(172, 'jhonan', '2015-06-24 01:07:05', '2015-06-23 18:07:25', 1),
(173, 'jhonan', '2015-06-24 01:07:29', '2015-06-23 18:08:31', 1),
(174, 'jhonan', '2015-06-24 01:08:35', '0000-00-00 00:00:00', 1),
(175, 'jhonan', '2015-06-24 02:03:54', '2015-06-23 19:05:59', 1),
(176, 'jhonan', '2015-06-24 02:06:03', '2015-06-23 19:16:22', 1),
(177, 'jhonan', '2015-06-24 02:16:27', '2015-06-23 19:16:40', 1),
(178, 'jhonan', '2015-06-24 02:16:44', '2015-06-23 20:46:55', 1),
(179, 'jhonan', '2015-06-24 03:47:00', '2015-06-23 22:26:05', 1),
(180, 'jhonan', '2015-06-24 05:26:10', '2015-06-23 22:29:08', 1),
(181, 'jhonan', '2015-06-24 05:29:12', '2015-06-23 22:29:56', 1),
(182, 'jhonan', '2015-06-24 05:30:00', '0000-00-00 00:00:00', 1),
(183, 'jhonan', '2015-06-24 20:01:29', '2015-06-24 13:20:55', 1),
(184, 'jhonan', '2015-06-24 20:22:31', '2015-06-24 13:30:43', 1),
(185, 'jhonan', '2015-06-24 20:30:49', '2015-06-24 13:45:29', 1),
(186, 'jhonan', '2015-06-24 20:45:38', '2015-06-24 13:46:24', 1),
(187, 'jhonan', '2015-06-24 20:47:22', '2015-06-24 14:12:25', 1),
(188, 'sa', '2015-06-24 21:12:30', '2015-06-24 14:12:37', 2),
(189, 'jhonan', '2015-06-24 21:12:41', '2015-06-24 19:01:31', 1),
(190, 'jhonan', '2015-06-25 02:03:08', '0000-00-00 00:00:00', 1),
(191, 'jhonan', '2015-06-26 20:10:11', '0000-00-00 00:00:00', 1),
(192, 'jhonan', '2015-06-30 19:46:53', '2015-06-30 16:28:00', 1),
(193, 'jhonan', '2015-06-30 23:28:06', '0000-00-00 00:00:00', 1),
(194, 'jhonan', '2015-07-01 20:00:14', '0000-00-00 00:00:00', 1),
(195, 'jhonan', '2015-07-02 20:03:56', '2015-07-02 16:47:57', 1),
(196, 'sa', '2015-07-02 23:48:31', '2015-07-02 16:57:16', 2),
(197, 'jhonan', '2015-07-02 23:57:22', '2015-07-02 18:06:50', 1),
(198, 'sa', '2015-07-03 01:06:54', '2015-07-02 18:06:59', 2),
(199, 'jhonan', '2015-07-03 01:07:04', '2015-07-02 18:08:37', 1),
(200, 'sa', '2015-07-03 01:08:44', '2015-07-02 19:04:01', 2),
(201, 'jhonan', '2015-07-03 02:04:06', '2015-07-02 19:04:10', 1),
(202, 'sa', '2015-07-03 02:04:15', '2015-07-02 19:16:48', 2),
(203, 'jhonan', '2015-07-03 02:16:53', '0000-00-00 00:00:00', 1),
(204, 'jhonan', '2015-07-03 20:29:08', '2015-07-03 20:14:29', 1),
(205, 'jhonan', '2015-07-04 03:14:40', '0000-00-00 00:00:00', 1),
(206, 'jhonan', '2015-07-04 22:58:41', '0000-00-00 00:00:00', 1),
(207, 'jhonan', '2015-07-05 00:57:31', '0000-00-00 00:00:00', 1),
(208, 'jhonan', '2015-07-05 08:22:16', '0000-00-00 00:00:00', 1),
(209, 'jhonan', '2015-07-05 08:52:38', '0000-00-00 00:00:00', 1),
(210, 'jhonan', '2015-07-06 00:05:13', '0000-00-00 00:00:00', 1),
(211, 'jhonan', '2015-07-06 10:07:50', '2015-07-06 17:11:08', 1),
(212, 'jhonan', '2015-07-07 00:11:12', '0000-00-00 00:00:00', 1),
(213, 'jhonan', '2015-07-07 20:11:43', '2015-07-07 19:24:09', 1),
(214, 'jhonan', '2015-07-08 02:24:13', '2015-07-07 19:56:35', 1),
(215, 'jhonan', '2015-07-08 02:56:39', '0000-00-00 00:00:00', 1),
(216, 'jhonan', '2015-07-08 19:59:08', '2015-07-08 17:27:14', 1),
(217, 'jhonan7', '2015-07-09 00:27:34', '2015-07-08 17:30:37', 28),
(218, 'jhonan7', '2015-07-09 00:30:49', '2015-07-08 17:31:43', 28),
(219, 'jhonan', '2015-07-09 00:31:48', '2015-07-08 17:35:34', 1),
(220, 'jhonan7', '2015-07-09 00:36:30', '2015-07-08 17:38:22', 28),
(221, 'jhonan7', '2015-07-09 00:45:42', '2015-07-08 17:45:47', 28),
(222, 'jhonan', '2015-07-09 00:45:52', '2015-07-08 17:46:01', 1),
(223, 'jhonan', '2015-07-09 00:46:12', '2015-07-08 17:47:02', 1),
(224, 'jhonan', '2015-07-09 00:47:07', '2015-07-08 17:47:55', 1),
(225, 'jhonan', '2015-07-09 00:48:00', '2015-07-08 19:22:31', 1),
(226, 'omar7', '2015-07-09 02:22:40', '2015-07-08 19:39:35', 30),
(227, 'jhonan', '2015-07-09 02:41:05', '2015-07-08 19:41:36', 1),
(228, 'omar7', '2015-07-09 02:41:49', '2015-07-08 19:46:40', 30),
(229, 'jhonan', '2015-07-09 02:46:44', '0000-00-00 00:00:00', 1),
(230, 'jhonan', '2015-07-09 04:51:59', '0000-00-00 00:00:00', 1),
(231, 'jhonan', '2015-07-09 20:15:38', '0000-00-00 00:00:00', 1),
(232, 'jhonan', '2015-07-10 20:05:30', '0000-00-00 00:00:00', 1),
(233, 'jhonan', '2015-07-13 19:58:53', '2015-07-13 22:46:19', 1),
(234, 'jhonan', '2015-07-14 05:46:23', '2015-07-13 22:54:24', 1),
(235, 'jhonan', '2015-07-14 05:54:29', '2015-07-13 22:57:09', 1),
(236, 'imagina', '2015-07-14 05:57:18', '2015-07-13 22:59:53', 45),
(237, 'jhonan', '2015-07-14 05:59:59', '0000-00-00 00:00:00', 1),
(238, 'jhonan', '2015-07-14 20:14:27', '2015-07-14 16:06:07', 1),
(239, 'jhonan', '2015-07-14 23:06:30', '2015-07-14 16:06:56', 1),
(240, 'imagina', '2015-07-14 23:07:02', '2015-07-14 16:07:33', 45),
(241, 'imagina', '2015-07-14 23:07:51', '2015-07-14 17:52:15', 1),
(242, 'imagina', '2015-07-15 02:04:13', '2015-07-14 19:10:24', 1),
(243, 'imagina', '2015-07-15 02:11:59', '2015-07-14 19:16:49', 1),
(244, 'imagina', '2015-07-15 02:17:00', '2015-07-14 20:33:04', 1),
(245, 'imagina', '2015-07-15 03:33:38', '2015-07-14 21:10:58', 1),
(246, 'jhonan', '2015-07-15 04:13:30', '2015-07-14 21:14:53', 1),
(247, 'zidane', '2015-07-15 04:15:00', '2015-07-14 21:18:40', 48),
(248, 'jsantiago', '2015-07-15 04:37:46', '2015-07-14 21:38:25', 50),
(249, 'jsantiago', '2015-07-15 04:39:06', '2015-07-14 21:39:58', 50),
(250, 'imagina', '2015-07-15 04:40:07', '2015-07-14 21:40:26', 49),
(251, 'imagina', '2015-07-15 04:40:33', '2015-07-14 21:42:32', 49),
(252, 'imagina', '2015-07-15 04:43:48', '0000-00-00 00:00:00', 1),
(253, 'imagina', '2015-07-15 19:55:26', '2015-07-15 16:00:23', 1),
(254, 'jsantos', '2015-07-15 23:00:43', '2015-07-15 16:07:22', 2),
(255, 'imagina', '2015-07-15 23:07:29', '2015-07-15 16:07:33', 1),
(256, 'imagina', '2015-07-15 23:07:53', '2015-07-15 17:08:03', 1),
(257, 'jsantos', '2015-07-16 00:08:17', '2015-07-15 17:09:13', 2),
(258, 'imagina', '2015-07-16 00:09:21', '0000-00-00 00:00:00', 1),
(259, 'imagina', '2015-07-16 20:02:24', '0000-00-00 00:00:00', 1),
(260, 'imagina', '2015-07-17 19:56:58', '0000-00-00 00:00:00', 1),
(261, 'imagina', '2015-07-20 20:05:58', '2015-07-20 14:16:39', 1),
(262, 'imagina', '2015-07-20 21:19:41', '2015-07-20 22:32:53', 1),
(263, 'imagina', '2015-07-21 05:39:51', '2015-07-20 22:41:30', 1),
(264, 'imagina', '2015-07-21 06:00:25', '2015-07-20 23:00:28', 1),
(265, 'imagina', '2015-07-21 06:07:10', '0000-00-00 00:00:00', 1),
(266, 'imagina', '2015-07-21 20:11:45', '0000-00-00 00:00:00', 1),
(267, 'imagina', '2015-07-22 20:15:11', '2015-07-22 22:04:28', 1),
(268, 'imagina', '2015-07-23 05:04:36', '2015-07-22 22:10:48', 1),
(269, 'imagina', '2015-07-23 05:12:11', '2015-07-22 22:12:14', 1),
(270, 'imagina', '2015-07-23 05:20:55', '2015-07-22 22:20:58', 1),
(271, 'imagina', '2015-07-23 05:46:21', '0000-00-00 00:00:00', 1),
(272, 'imagina', '2015-07-23 06:28:03', '0000-00-00 00:00:00', 1),
(273, 'imagina', '2015-07-23 20:10:15', '2015-07-23 14:41:09', 1),
(274, 'email2', '2015-07-23 21:41:16', '2015-07-23 14:41:24', 8),
(275, 'imagina', '2015-07-23 21:41:59', '2015-07-23 15:19:48', 1),
(276, 'imagina', '2015-07-23 22:21:39', '2015-07-23 15:39:30', 1),
(277, 'imagina', '2015-07-23 22:46:27', '2015-07-23 17:30:58', 1),
(278, 'email1', '2015-07-24 00:31:09', '2015-07-23 17:32:36', 7),
(279, 'imagina', '2015-07-24 00:33:29', '2015-07-23 17:34:52', 1),
(280, 'imagina', '2015-07-24 00:43:52', '2015-07-23 19:20:54', 1),
(281, 'email1', '2015-07-24 02:21:02', '2015-07-23 20:02:25', 7),
(282, 'imagina', '2015-07-24 03:02:33', '2015-07-23 20:55:09', 1),
(283, 'imagina', '2015-07-24 03:57:51', '2015-07-23 21:57:44', 1),
(284, 'email', '2015-07-24 04:57:54', '2015-07-23 21:58:36', 7),
(285, 'imagina', '2015-07-24 05:34:58', '2015-07-23 23:02:42', 1),
(286, 'imagina', '2015-07-24 20:23:30', '2015-07-24 13:23:44', 1),
(287, 'imagina', '2015-07-24 20:25:58', '0000-00-00 00:00:00', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_almacen`
--

CREATE TABLE IF NOT EXISTS `tipo_almacen` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(75) NOT NULL,
  `COMENTARIO` varchar(45) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Volcado de datos para la tabla `tipo_almacen`
--

INSERT INTO `tipo_almacen` (`ID`, `CODIGO`, `DESCRIPCION`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, '0001', 'Almacen de Materia Primas', 'Almacen de Materia Primas', '1', '1', '2015-07-17 17:49:30', 1),
(2, '0002', 'almacen de distribución', '', '1', '0', '2015-07-20 15:40:26', 1),
(3, '0003', 'almacen fierros', 'comentario', '1', '1', '2015-07-21 14:36:00', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_auditoria`
--

CREATE TABLE IF NOT EXISTS `tipo_auditoria` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `DESCRIPCION` varchar(75) DEFAULT NULL,
  `FECH_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_bien`
--

CREATE TABLE IF NOT EXISTS `tipo_bien` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=3 ;

--
-- Volcado de datos para la tabla `tipo_bien`
--

INSERT INTO `tipo_bien` (`ID`, `CODIGO`, `DESCRIPCION`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, '00001', 'Materia Prima', 'Materia Prima', '1', '1', '2015-07-16 14:20:57', 1),
(2, '00002', 'Productos terminados', 'Productos terminados', '1', '2', '2015-07-16 22:55:52', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_movimiento`
--

CREATE TABLE IF NOT EXISTS `tipo_movimiento` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_ubicacion`
--

CREATE TABLE IF NOT EXISTS `tipo_ubicacion` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(70) NOT NULL,
  `COMENTARIO` varchar(200) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Volcado de datos para la tabla `tipo_ubicacion`
--

INSERT INTO `tipo_ubicacion` (`ID`, `CODIGO`, `DESCRIPCION`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, '0001', 'almacen', 'almacen', '1', '1', '2015-07-17 15:42:57', 1),
(3, '0002', 'Mesa', 'Mesa', '0', '0', '2015-07-17 21:35:03', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_uni_medida`
--

CREATE TABLE IF NOT EXISTS `tipo_uni_medida` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(40) DEFAULT NULL,
  `DESCRIPCION` varchar(50) DEFAULT NULL,
  `COMENTARIO` varchar(70) DEFAULT NULL,
  `ESTADO` varchar(1) DEFAULT NULL,
  `VISIBLE` varchar(1) DEFAULT NULL,
  `FEC_CREACION` timestamp NULL DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=15 ;

--
-- Volcado de datos para la tabla `tipo_uni_medida`
--

INSERT INTO `tipo_uni_medida` (`ID`, `CODIGO`, `DESCRIPCION`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(10, '00001', 'Masa', 'Masa', '1', '1', '2015-07-13 13:09:45', 1),
(11, '00002', 'Volumen', 'volumen', '1', '0', '2015-07-13 14:08:13', 1),
(12, '0003', 'Longitud', 'Longitud', '1', '1', '2015-07-13 19:22:45', 1),
(13, '0004', 'Capacidad', 'Capacidad', '1', '1', '2015-07-13 19:23:01', 1),
(14, '0001', 'sada', '', '1', '0', '2015-07-20 21:02:25', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ubicacion`
--

CREATE TABLE IF NOT EXISTS `ubicacion` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `COMENTARIO` varchar(500) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `TIPO_UBICACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `TIPO_UBICACION` (`TIPO_UBICACION`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=2 ;

--
-- Volcado de datos para la tabla `ubicacion`
--

INSERT INTO `ubicacion` (`ID`, `CODIGO`, `DESCRIPCION`, `COMENTARIO`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`, `TIPO_UBICACION`) VALUES
(1, '00001', 'fila1', 'fila', '1', '0', '2015-07-23 16:37:55', 1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `unidad_equivalencia`
--

CREATE TABLE IF NOT EXISTS `unidad_equivalencia` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `UNI_MEDIDA_ID` int(11) NOT NULL,
  `ALTERNATIVA_ID` int(11) DEFAULT NULL,
  `FACTOR_UNI` decimal(10,2) DEFAULT NULL,
  `ESTADO` varchar(1) DEFAULT NULL,
  `VISIBLE` varchar(1) DEFAULT NULL,
  `USU_CREACION` int(11) DEFAULT NULL,
  `FACTOR_ALT` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_UNIDAD_MEDIDA_EQUIVALENCIA_UNI_MEDIDA1` (`UNI_MEDIDA_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=2842 ;

--
-- Volcado de datos para la tabla `unidad_equivalencia`
--

INSERT INTO `unidad_equivalencia` (`ID`, `UNI_MEDIDA_ID`, `ALTERNATIVA_ID`, `FACTOR_UNI`, `ESTADO`, `VISIBLE`, `USU_CREACION`, `FACTOR_ALT`) VALUES
(6, 23, 22, '100.00', '1', '0', 1, '1.00'),
(7, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2805, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2806, 24, 26, '1000.00', '1', '0', 1, '1.00'),
(2807, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2808, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2809, 24, 23, '1000.00', '1', '0', 1, '1.00'),
(2810, 24, 26, '1000.00', '1', '0', 1, '1.00'),
(2811, 24, 22, '1000.00', '1', '0', 1, '1.00'),
(2812, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2813, 24, 22, '1000.00', '1', '0', 1, '1.00'),
(2814, 24, 23, '1000.00', '1', '0', 1, '1.00'),
(2815, 24, 22, '1000.00', '1', '0', 1, '10.00'),
(2816, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2817, 24, 22, '1000.00', '1', '0', 1, '1.00'),
(2818, 24, 23, '1000.00', '1', '0', 1, '1.00'),
(2819, 22, 26, '1.00', '1', '0', 1, '100.00'),
(2820, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2821, 24, 22, '1000.00', '1', '0', 1, '1.00'),
(2822, 24, 23, '1000.00', '1', '0', 1, '1.00'),
(2823, 24, 26, '1000.00', '1', '0', 1, '1.00'),
(2824, 22, 23, '1.00', '1', '0', 1, '10.00'),
(2825, 22, 24, '1.00', '1', '0', 1, '100.00'),
(2826, 22, 21, '1.00', '1', '0', 1, '1000.00'),
(2827, 22, 21, '1.00', '1', '0', 1, '1000.00'),
(2828, 22, 23, '1.00', '1', '0', 1, '10.00'),
(2829, 22, 24, '1.00', '1', '0', 1, '100.00'),
(2830, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2831, 24, 22, '1000.00', '1', '0', 1, '1.00'),
(2832, 24, 23, '1000.00', '1', '0', 1, '1.00'),
(2833, 22, 21, '1.00', '1', '0', 1, '1000.00'),
(2834, 22, 23, '1.00', '1', '0', 1, '10.00'),
(2835, 24, 21, '1000.00', '1', '0', 1, '1.00'),
(2836, 24, 22, '1000.00', '1', '0', 1, '1.00'),
(2837, 24, 23, '1000.00', '1', '0', 1, '1.00'),
(2838, 24, 26, '1000.00', '1', '1', 1, '1.00'),
(2839, 22, 21, '1.00', '1', '1', 1, '1000.00'),
(2840, 22, 23, '1.00', '1', '1', 1, '10.00'),
(2841, 22, 24, '1.00', '1', '1', 1, '1000.00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `uni_medida`
--

CREATE TABLE IF NOT EXISTS `uni_medida` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CODIGO` varchar(45) NOT NULL,
  `UNIDAD` int(11) DEFAULT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  `DESCRIPCION` varchar(45) NOT NULL,
  `TIPO_ID` int(11) DEFAULT NULL,
  `SIMBOLO` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `TIPO_ID` (`TIPO_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=27 ;

--
-- Volcado de datos para la tabla `uni_medida`
--

INSERT INTO `uni_medida` (`ID`, `CODIGO`, `UNIDAD`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`, `DESCRIPCION`, `TIPO_ID`, `SIMBOLO`) VALUES
(21, '0001', NULL, '1', '1', '2015-07-20 20:42:16', 1, 'Kilogramo', 10, 'Kg'),
(22, '0002', 10, '1', '1', '2015-07-23 16:23:06', 1, 'Caja', 13, 'caja'),
(23, '0003', 1, '1', '0', '2015-07-23 16:48:09', 1, 'Unidad', 13, 'uni'),
(24, '0004', NULL, '1', '0', '2015-07-23 16:48:06', 1, 'Gramo', 10, 'Gr'),
(25, '00005', 2, '1', '0', '2015-07-23 16:48:02', 1, 'miligramo', 10, 'mg'),
(26, '00005', 1, '1', '0', '2015-07-23 16:47:59', 1, 'miligramo', 10, 'mg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE IF NOT EXISTS `usuario` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `PERSONA_ID` int(11) NOT NULL,
  `USUARIO` varchar(45) NOT NULL,
  `CLAVE` varchar(500) NOT NULL,
  `ESTADO` varchar(1) NOT NULL,
  `VISIBLE` varchar(1) NOT NULL,
  `FEC_CREACION` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `USU_CREACION` int(11) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_USUARIO_PERSONA` (`PERSONA_ID`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=9 ;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`ID`, `PERSONA_ID`, `USUARIO`, `CLAVE`, `ESTADO`, `VISIBLE`, `FEC_CREACION`, `USU_CREACION`) VALUES
(1, 1, 'imagina', 'b25Ddy92S1dmQ2dWeVlKWDlONDFOZz09', '1', '1', '2015-07-23 20:57:30', 1);

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `almacen`
--
ALTER TABLE `almacen`
  ADD CONSTRAINT `fk_ALMACEN_TIPO_ALMACEN1` FOREIGN KEY (`TIPO_ALMACEN_ID`) REFERENCES `tipo_almacen` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `area`
--
ALTER TABLE `area`
  ADD CONSTRAINT `fk_AREA_AREA1` FOREIGN KEY (`AREA_ID`) REFERENCES `area` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD CONSTRAINT `fk_AUDITORIA_TIPO_AUDITORIA1` FOREIGN KEY (`TIPO_AUDITORIA_ID`) REFERENCES `tipo_auditoria` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `bien`
--
ALTER TABLE `bien`
  ADD CONSTRAINT `fk_BIEN_TIPO_BIEN1` FOREIGN KEY (`TIPO_BIEN_ID`) REFERENCES `tipo_bien` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `bien_almacen`
--
ALTER TABLE `bien_almacen`
  ADD CONSTRAINT `fk_BIEN_ALMACEN_ALMACEN1` FOREIGN KEY (`ALMACEN_ID`) REFERENCES `almacen` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_BIEN_ALMACEN_BIEN1` FOREIGN KEY (`BIEN_ID`) REFERENCES `bien` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `det_int_ordbien`
--
ALTER TABLE `det_int_ordbien`
  ADD CONSTRAINT `fk_DET_INT_ORDBIEN_DET_ORD_BIE1` FOREIGN KEY (`DET_ORD_BIE_ID`) REFERENCES `det_mov_bie` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_INT_ORDBIEN_INTERNAMIENTO1` FOREIGN KEY (`INTERNAMIENTO_ID`) REFERENCES `internamiento` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `det_kar_bie`
--
ALTER TABLE `det_kar_bie`
  ADD CONSTRAINT `fk_DET_KAR_BIE_BIEN1` FOREIGN KEY (`BIEN_ID`) REFERENCES `bien` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_KAR_BIE_KARDEX1` FOREIGN KEY (`KARDEX_ID`) REFERENCES `kardex` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `det_mov_bie`
--
ALTER TABLE `det_mov_bie`
  ADD CONSTRAINT `fk_DET_BIE_ORD_UNI_MEDIDA1` FOREIGN KEY (`UNI_MEDIDA_ID`) REFERENCES `uni_medida` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_ORD_BIE_BIEN1` FOREIGN KEY (`BIEN_ID`) REFERENCES `bien` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_ORD_BIE_MOVIMIENTO1` FOREIGN KEY (`MOVIMIENTO_ID`) REFERENCES `movimiento` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `det_opc_per`
--
ALTER TABLE `det_opc_per`
  ADD CONSTRAINT `fk_DET_OPC_PER_OPCION1` FOREIGN KEY (`OPCION_ID`) REFERENCES `opcion` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_OPC_PER_PERFIL1` FOREIGN KEY (`PERFIL_ID`) REFERENCES `perfil` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `det_ubi_bie`
--
ALTER TABLE `det_ubi_bie`
  ADD CONSTRAINT `fk_DET_UBI_BIE_ALMACEN1` FOREIGN KEY (`ALMACEN_ID`) REFERENCES `almacen` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_UBI_BIE_BIEN1` FOREIGN KEY (`BIEN_ID`) REFERENCES `bien` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_UBI_BIE_LOCACION1` FOREIGN KEY (`LOCACION_ID`) REFERENCES `locacion` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_UBI_BIE_UBICACION1` FOREIGN KEY (`UBICACION_ID`) REFERENCES `ubicacion` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `det_usu_per`
--
ALTER TABLE `det_usu_per`
  ADD CONSTRAINT `fk_DET_PER_USU_PERFIL1` FOREIGN KEY (`PERFIL_ID`) REFERENCES `perfil` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_DET_PER_USU_USUARIO1` FOREIGN KEY (`USUARIO_ID`) REFERENCES `usuario` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `internamiento`
--
ALTER TABLE `internamiento`
  ADD CONSTRAINT `fk_INTERNAMIENTO_ORDEN_COMPRA1` FOREIGN KEY (`ORDEN_COMPRA_ID`) REFERENCES `orden_compra` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `locacion`
--
ALTER TABLE `locacion`
  ADD CONSTRAINT `fk_LOCACION_UBICACION1` FOREIGN KEY (`UBICACION_ID`) REFERENCES `ubicacion` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `log_acceso`
--
ALTER TABLE `log_acceso`
  ADD CONSTRAINT `fk_LOG_ACCESO_USUARIO1` FOREIGN KEY (`USUARIO_ID`) REFERENCES `usuario` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `log_operacion`
--
ALTER TABLE `log_operacion`
  ADD CONSTRAINT `fk_LOG_OPERACION_LOG_ACCESO1` FOREIGN KEY (`LOG_ACCESO_ID`) REFERENCES `log_acceso` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `movimiento`
--
ALTER TABLE `movimiento`
  ADD CONSTRAINT `fk_MOVIMIENTO_ALMACEN1` FOREIGN KEY (`ALMACEN_ID`) REFERENCES `almacen` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_MOVIMIENTO_ORDEN_COMPRA1` FOREIGN KEY (`ORDEN_COMPRA_ID`) REFERENCES `orden_compra` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_MOVIMIENTO_PERSONA1` FOREIGN KEY (`PERSONA_ID`) REFERENCES `persona` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_MOVIMIENTO_TIPO_MOVIMIENTO1` FOREIGN KEY (`TIPO_MOVIMIENTO_ID`) REFERENCES `tipo_movimiento` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `opcion`
--
ALTER TABLE `opcion`
  ADD CONSTRAINT `fk_OPCION_OPCION1` FOREIGN KEY (`OPCION_ID_PREDECESOR`) REFERENCES `opcion` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `ord_documento`
--
ALTER TABLE `ord_documento`
  ADD CONSTRAINT `fk_ORD_DOCUMENTO_ORDEN_COMPRA1` FOREIGN KEY (`ORDEN_COMPRA_ID`) REFERENCES `orden_compra` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `perfil_empresa`
--
ALTER TABLE `perfil_empresa`
  ADD CONSTRAINT `perfil_empresa_ibfk_1` FOREIGN KEY (`EMPRESA_ID`) REFERENCES `empresa` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `perfil_empresa_ibfk_2` FOREIGN KEY (`PERFIL_ID`) REFERENCES `perfil` (`ID`);

--
-- Filtros para la tabla `persona`
--
ALTER TABLE `persona`
  ADD CONSTRAINT `fk_PERSONA_AREA1` FOREIGN KEY (`AREA_ID`) REFERENCES `area` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `ubicacion`
--
ALTER TABLE `ubicacion`
  ADD CONSTRAINT `ubicacion_ibfk_1` FOREIGN KEY (`TIPO_UBICACION`) REFERENCES `tipo_ubicacion` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `unidad_equivalencia`
--
ALTER TABLE `unidad_equivalencia`
  ADD CONSTRAINT `fk_UNIDAD_MEDIDA_EQUIVALENCIA_UNI_MEDIDA1` FOREIGN KEY (`UNI_MEDIDA_ID`) REFERENCES `uni_medida` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `uni_medida`
--
ALTER TABLE `uni_medida`
  ADD CONSTRAINT `uni_medida_ibfk_1` FOREIGN KEY (`TIPO_ID`) REFERENCES `tipo_uni_medida` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_USUARIO_PERSONA` FOREIGN KEY (`PERSONA_ID`) REFERENCES `persona` (`ID`) ON DELETE NO ACTION ON UPDATE NO ACTION;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
