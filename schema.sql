
CREATE DATABASE IF NOT EXISTS ingresos_tecnicos
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ingresos_tecnicos;

CREATE TABLE IF NOT EXISTS usuarios (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username        VARCHAR(60)  NOT NULL UNIQUE,
  email           VARCHAR(150) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  nombre_completo VARCHAR(150) NOT NULL,
  rol             VARCHAR(20)  NOT NULL DEFAULT 'tecnico',
  firma_path      VARCHAR(255) DEFAULT NULL,
  firma_admin     VARCHAR(255) DEFAULT NULL,
  p12_path        VARCHAR(255) DEFAULT NULL,
  p12_password    VARCHAR(255) DEFAULT NULL,
  creado_en       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clientes (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombres        VARCHAR(150) NOT NULL,
  cedula_ruc     VARCHAR(20)  DEFAULT NULL,
  celular        VARCHAR(20)  DEFAULT NULL,
  correo         VARCHAR(150) DEFAULT NULL,
  creado_en      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                              ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ingresos (
  id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  numero_ingreso          VARCHAR(30)  NOT NULL UNIQUE,
  usuario_id              INT UNSIGNED DEFAULT NULL,
  tecnico                 VARCHAR(150) DEFAULT NULL,
  cliente_nombre          VARCHAR(150) NOT NULL,
  cliente_cedula          VARCHAR(20)  DEFAULT NULL,
  cliente_celular         VARCHAR(20)  DEFAULT NULL,
  cliente_correo          VARCHAR(150) DEFAULT NULL,
  equipo_tipo             VARCHAR(60)  DEFAULT NULL,
  equipo_marca            VARCHAR(80)  DEFAULT NULL,
  equipo_modelo           VARCHAR(80)  DEFAULT NULL,
  equipo_serie            VARCHAR(80)  DEFAULT NULL,
  password_equipo         VARCHAR(150) DEFAULT NULL,
  estado_fisico           TEXT         DEFAULT NULL,
  detalles_realizar       TEXT         DEFAULT NULL,
  enciende                TINYINT(1) NOT NULL DEFAULT 0,
  pantalla_ok             TINYINT(1) NOT NULL DEFAULT 0,
  teclado_ok              TINYINT(1) NOT NULL DEFAULT 0,
  bateria_ok              TINYINT(1) NOT NULL DEFAULT 0,
  chk_puertos_usb         TINYINT(1) NOT NULL DEFAULT 0,
  chk_webcam              TINYINT(1) NOT NULL DEFAULT 0,
  trae_cargador           TINYINT(1) NOT NULL DEFAULT 0,
  trae_cable_poder        TINYINT(1) NOT NULL DEFAULT 0,
  trae_mouse              TINYINT(1) NOT NULL DEFAULT 0,
  trae_teclado_externo    TINYINT(1) NOT NULL DEFAULT 0,
  trae_monitor            TINYINT(1) NOT NULL DEFAULT 0,
  cables_adicionales      VARCHAR(255) DEFAULT NULL,
  cliente_acepta_apertura TINYINT(1) NOT NULL DEFAULT 0,
  hw_procesador           VARCHAR(120) DEFAULT NULL,
  hw_ram_cantidad         VARCHAR(40)  DEFAULT NULL,
  hw_ram_capacidad        VARCHAR(40)  DEFAULT NULL,
  hw_ram_tipo             VARCHAR(40)  DEFAULT NULL,
  hw_almacenamiento_json  TEXT         DEFAULT NULL,
  hw_grafica              VARCHAR(120) DEFAULT NULL,
  hw_pantalla             VARCHAR(120) DEFAULT NULL,
  piezas_reemplazo_json   TEXT         DEFAULT NULL,
  ruta_pdf                VARCHAR(255) DEFAULT NULL,
  creado_en               TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ingresos_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fotos_ingreso (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ingreso_id  INT UNSIGNED NOT NULL,
  ruta_archivo VARCHAR(255) NOT NULL,
  creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fotos_ingreso
    FOREIGN KEY (ingreso_id) REFERENCES ingresos (id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sesiones_qr (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_token VARCHAR(64) NOT NULL UNIQUE,
  estado        VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fotos_temporales (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_token VARCHAR(64)  NOT NULL,
  ruta_archivo  VARCHAR(255) NOT NULL,
  creado_en     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_fotos_temp_token (session_token)
) ENGINE=InnoDB;
