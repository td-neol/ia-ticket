CREATE DATABASE IF NOT EXISTS iaticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE iaticket;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS legticket;
DROP TABLE IF EXISTS legteam_member;
DROP TABLE IF EXISTS legsubkind;
DROP TABLE IF EXISTS legkind;
DROP TABLE IF EXISTS legpriority;
DROP TABLE IF EXISTS legstatus;
DROP TABLE IF EXISTS legcategory;
DROP TABLE IF EXISTS legproject;
DROP TABLE IF EXISTS setting;
DROP TABLE IF EXISTS person;
DROP TABLE IF EXISTS user;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE user (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(50),
	lastname VARCHAR(50),
	username VARCHAR(50),
	email VARCHAR(255),
	password VARCHAR(60),
	image VARCHAR(255),
	role_title VARCHAR(255),
	status INT DEFAULT 1,
	kind INT DEFAULT 1,
	created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE legteam_member (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	team_id INT NOT NULL,
	name VARCHAR(100) NOT NULL,
	role_title VARCHAR(150) NOT NULL DEFAULT '',
	image VARCHAR(255) NOT NULL DEFAULT '',
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_legteam_member_team (team_id),
	CONSTRAINT fk_legteam_member_team FOREIGN KEY (team_id) REFERENCES user (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password usuarios equipo: "admin" -> sha1(md5("admin")); usuario "transformacion": "digital" -> sha1(md5("digital"))
INSERT INTO user (id, name, lastname, username, email, password, status, kind, created_at) VALUES
(1, 'Jorge', 'Zubirán', 'jzubiran', 'jzubiran@psicofarma.com.mx', SHA1(MD5('admin')), 1, 1, NOW()),
(2, 'Héctor', 'Trujillo', 'htrujillo', 'htrujillo@psicofarma.com.mx', SHA1(MD5('admin')), 1, 1, NOW()),
(3, 'Néstor', 'Salinas', 'nsalinas', 'nsalinas@psicofarma.com.mx', SHA1(MD5('admin')), 1, 2, NOW()),
(4, 'Juan', 'Díaz', 'jdiaz', 'jdiaz@psicofarma.com.mx', SHA1(MD5('admin')), 1, 2, NOW()),
(5, 'Vacante', 'BI & Datos', 'vacante.bi', 'vacante.bi@psicofarma.com.mx', SHA1(MD5('admin')), 1, 2, NOW()),
(6, 'Transformación', 'Digital', 'transformacion', 'transformacion@psicofarma.com.mx', SHA1(MD5('digital')), 1, 1, NOW());

CREATE TABLE person (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	code VARCHAR(100),
	name VARCHAR(100),
	lastname VARCHAR(100),
	email VARCHAR(255),
	address VARCHAR(255),
	phone VARCHAR(100),
	image VARCHAR(255),
	created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO person (id, code, name, lastname, email, phone, address, created_at) VALUES
(1, 'SEDE-001', 'División del Norte', '', 'division@psicofarma.com.mx', '55-5555-0001', 'Av. División del Norte, CDMX', NOW()),
(2, 'SEDE-002', 'Tlalpan', '', 'tlalpan@psicofarma.com.mx', '55-5555-0002', 'Calz. de Tlalpan, CDMX', NOW()),
(3, 'SEDE-003', 'Vallejo', '', 'vallejo@psicofarma.com.mx', '55-5555-0003', 'Zona Industrial Vallejo, CDMX', NOW()),
(4, 'SEDE-004', 'Toluca', '', 'toluca@psicofarma.com.mx', '722-555-0004', 'Parque Industrial Toluca, Edo. Méx.', NOW());

CREATE TABLE setting (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100) NOT NULL UNIQUE,
	label VARCHAR(200) NOT NULL,
	kind INT,
	val TEXT,
	cfg_id INT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO setting (name, label, kind, val) VALUES
('general_main_title', 'Titulo Principal', 1, 'PSICOFARMA TECH - IA TICKETS'),
('general_version', 'Version', 1, 'v4.0'),
('general_author', 'Autor', 1, 'Transformación Digital - Psicofarma'),
('general_year', 'Año', 1, '2026');

CREATE TABLE legproject (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(200),
	description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legproject (id, name, description) VALUES
(1, 'Marketing', 'Mercadotecnia, campañas, eventos y productos'),
(2, 'Infraestructura y Redes', 'Servidores, VPN, enlaces y telefonía'),
(3, 'SAP / ERP Corporativo', 'Módulos financieros, inventarios y facturación'),
(4, 'CRM / Fuerza de Ventas', 'vCard, Cheques Digitales, CLM y Conquemed'),
(5, 'Legal y Regulatorio', 'Contratos, licitaciones y cumplimiento normativo'),
(6, 'Nuevos Negocios', 'Evaluación de proyectos, alianzas comerciales y nuevos productos'),
(7, 'Planta CEDPROF', 'Manufactura, calidad, almacenes y logística en Planta CEDPROF');

CREATE TABLE legcategory (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legcategory (id, name) VALUES
(1, 'Soporte Técnico'),
(2, 'Desarrollo / Nuevo Requerimiento'),
(3, 'Incidencia / Bug en Producción'),
(4, 'Accesos y Permisos'),
(5, 'Solicitud de Reporte / Datos'),
(6, 'Desarrollo de Sistemas y Aplicaciones: Creación de plataformas web, portales para clientes o empleados, sistemas de registro interno y nuevas funciones dentro de aplicaciones existentes.'),
(7, 'Inteligencia Artificial y Asistentes Virtuales (WhatsApp / Web): Chatbots inteligentes para atención a clientes o procesos internos en WhatsApp, lectura y extracción de datos en documentos/PDFs y agentes para responder consultas automáticas.'),
(8, 'Automatización de Procesos y Conexión de Sistemas: Conexión entre programas para evitar capturas manuales, alertas automáticas (correo, WhatsApp), envío periódico de archivos y flujos de trabajo sin intervención humana.'),
(9, 'Reportes, Métricas y Tableros (Dashboards): Diseño y actualización de dashboards interactivos, indicadores de negocio (KPIs), unificación de fuentes de datos y reportes ejecutivos programados.'),
(10, 'Digitalización y Asesoría Tecnológica: Revisión y mejora de procesos operativos, sustitución de formatos en papel o excels complejos, y acompañamiento para adoptar nuevas herramientas digitales.');

CREATE TABLE legkind (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legkind (id, name) VALUES
(1, 'Ticket'),
(2, 'Bug / Falla'),
(3, 'Mejora'),
(4, 'Requerimiento');

CREATE TABLE legsubkind (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100),
	kind_id INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legsubkind (id, name, kind_id) VALUES
(1, 'General', 1),
(2, 'Urgente Operativo', 2),
(3, 'Evolutivo', 3),
(4, 'Nuevo Módulo', 4);

CREATE TABLE legstatus (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legstatus (id, name) VALUES
(1, 'Recibida'),
(2, 'En Desarrollo'),
(3, 'Finalizada'),
(4, 'Cancelada'),
(5, 'Entregada / En Revisión');

CREATE TABLE legpriority (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legpriority (id, name) VALUES
(1, 'Alta'),
(2, 'Media'),
(3, 'Baja');

CREATE TABLE legticket (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	team_id INT NOT NULL DEFAULT 0,
	code VARCHAR(100),
	notificador VARCHAR(150),
	email VARCHAR(150),
	title VARCHAR(200),
	description TEXT,
	file VARCHAR(255),
	file2 VARCHAR(255),
	category_id INT,
	project_id INT,
	priority_id INT NOT NULL DEFAULT 2,
	user_id INT,
	status_id INT NOT NULL DEFAULT 1,
	kind_id INT NOT NULL DEFAULT 1,
	subkind_id INT DEFAULT 1,
	person_id INT,
	asigned_id INT,
	assigned_member_id INT NOT NULL DEFAULT 0,
	fte_hours DECIMAL(10,2) NOT NULL DEFAULT 0,
	fte_people INT NOT NULL DEFAULT 0,
	fte_cost_hour DECIMAL(12,2) NOT NULL DEFAULT 0,
	fte_annual_savings DECIMAL(12,2) NOT NULL DEFAULT 0,
	lic_current_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
	lic_new_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
	lic_net_savings DECIMAL(12,2) NOT NULL DEFAULT 0,
	err_incidents_month INT NOT NULL DEFAULT 0,
	err_reprocess_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
	err_annual_savings DECIMAL(12,2) NOT NULL DEFAULT 0,
	total_annual_savings DECIMAL(12,2) NOT NULL DEFAULT 0,
	roi_notes TEXT,
	created_at DATETIME,
	updated_at DATETIME,
	INDEX idx_legticket_team_created (team_id, created_at),
	INDEX idx_legticket_team_member (team_id, assigned_member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS legticket_message (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	ticket_id INT NOT NULL,
	author_name VARCHAR(150),
	author_type ENUM('solicitante', 'equipo_tech') DEFAULT 'solicitante',
	kind ENUM('mensaje', 'complemento', 'ajuste_falla') DEFAULT 'mensaje',
	message TEXT NOT NULL,
	attachment VARCHAR(255) DEFAULT '',
	is_read TINYINT(1) NOT NULL DEFAULT 0,
	read_at DATETIME NULL,
	created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
	INDEX (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS legproject_doc (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	ticket_id INT NOT NULL UNIQUE,
	tech_stack VARCHAR(255) DEFAULT '',
	repo_url VARCHAR(255) DEFAULT '',
	prod_url VARCHAR(255) DEFAULT '',
	server_host VARCHAR(150) DEFAULT '',
	version_tag VARCHAR(50) DEFAULT 'v1.0.0',
	architecture_notes TEXT,
	deploy_guide TEXT,
	updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	INDEX (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS legteam_portal_config (
	id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	team_id INT NOT NULL UNIQUE,
	primary_color VARCHAR(16) DEFAULT '#0284c7',
	gradient_start VARCHAR(16) DEFAULT '#0369a1',
	gradient_end VARCHAR(16) DEFAULT '#0f172a',
	logo_url VARCHAR(255) DEFAULT NULL,
	portal_title VARCHAR(150) DEFAULT NULL,
	portal_subtitle VARCHAR(255) DEFAULT NULL,
	cards_section_title VARCHAR(150) DEFAULT NULL,
	categories_config TEXT DEFAULT NULL,
	desc_label VARCHAR(150) DEFAULT NULL,
	desc_placeholder TEXT DEFAULT NULL,
	custom_field_enabled TINYINT(1) DEFAULT 0,
	custom_field_label VARCHAR(150) DEFAULT NULL,
	custom_field_placeholder VARCHAR(255) DEFAULT NULL,
	updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	INDEX (team_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO legticket (code, notificador, title, description, category_id, project_id, priority_id, user_id, status_id, kind_id, subkind_id, person_id, asigned_id, created_at, updated_at) VALUES
('TK-2026-001', 'Dr. Alejandro Ruiz', 'Error al sincronizar Cheques Digitales en región Norte', 'No se reflejan los canjes de las últimas 24 horas en el tablero.', 3, 4, 1, 1, 3, 2, 2, 4, 2, DATE_SUB(NOW(), INTERVAL 28 DAY), DATE_SUB(NOW(), INTERVAL 26 DAY)),
('TK-2026-002', 'María Fernanda Soto', 'Alta de nuevo usuario médico en plataforma vCard', 'Solicito generación de perfil y QR para médico de nuevo ingreso.', 4, 4, 2, 3, 3, 1, 1, 1, 3, DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 24 DAY)),
('TK-2026-003', 'Lic. Jorge Ramírez', 'Revisión de plantilla de contrato de distribución', 'Actualizar cláusulas de confidencialidad en el generador PDF.', 2, 5, 2, 4, 3, 4, 4, 2, 5, DATE_SUB(NOW(), INTERVAL 22 DAY), DATE_SUB(NOW(), INTERVAL 19 DAY)),
('TK-2026-004', 'Ing. Pedro Sánchez', 'Intermitencia en túnel VPN de Planta Tlalpan', 'Se presentan desconexiones cada 2 horas hacia el servidor central.', 1, 2, 1, 2, 3, 2, 2, 5, 4, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY)),
('TK-2026-005', 'Contabilidad General', 'Diferencia en póliza de inventario SAP lote 409', 'El reporte de existencias no cuadra con almacén central.', 3, 3, 1, 1, 2, 2, 2, 5, 2, DATE_SUB(NOW(), INTERVAL 17 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
('TK-2026-006', 'Dirección Comercial', 'Exportación de reporte mensual de volumetría a Excel', 'Se requiere columna adicional de porcentaje de cumplimiento.', 5, 1, 2, 3, 3, 3, 3, 1, 2, DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 13 DAY)),
('TK-2026-007', 'Coordinación Médica', 'Actualización de catálogo de productos OTC 2026', 'Agregar nuevas presentaciones al módulo CRM OTC.', 2, 4, 3, 5, 3, 4, 4, 2, 3, DATE_SUB(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY)),
('TK-2026-008', 'Recursos Humanos', 'Falla en carga de CV en portal Bolsa de Trabajo', 'Archivos PDF mayores a 4MB muestran error 500.', 3, 1, 1, 4, 2, 2, 2, 5, 2, DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
('TK-2026-009', 'Auditoría Interna', 'Permisos de solo lectura en tableros Superset', 'Asignar rol de consulta para equipo de auditoría.', 4, 1, 3, 1, 3, 1, 1, 3, 4, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY)),
('TK-2026-010', 'Gerencia Distrito Sur', 'Duplicidad de registros médicos en consulta Conquemed', 'Al buscar por apellido aparecen dos IDs distintos sin correo.', 3, 4, 2, 3, 2, 2, 1, 3, 3, DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
('TK-2026-011', 'Logística y Embarques', 'Impresora térmica de códigos de barras no responde', 'No imprime etiquetas EAN13 en línea de empaque 2.', 1, 2, 1, 2, 3, 1, 2, 5, 4, DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
('TK-2026-012', 'Jurídico Corporativo', 'Cancelación de folio duplicado en sistema Legal', 'El folio LEG-892 se registró dos veces por error.', 1, 5, 3, 5, 4, 1, 1, 1, 5, DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
('TK-2026-013', 'Fuerza de Ventas Bajío', 'Restablecimiento de contraseña de representante', 'El usuario no recibe correo de recuperación.', 4, 4, 2, 3, 3, 1, 1, 2, 3, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
('TK-2026-014', 'Planeación Financiera', 'Integración de indicadores de cheques con BigQuery', 'Automatizar la vista de cupones aplicados vs pendientes.', 5, 1, 1, 1, 2, 4, 4, 1, 2, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('TK-2026-015', 'Compras Internacionales', 'Error al adjuntar factura XML en portal proveedores', 'Rechaza archivo con complemento de pago 2.0.', 3, 3, 1, 4, 1, 2, 2, 4, 2, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
('TK-2026-016', 'Marketing Farmacéutico', 'Ajuste de colores institucionales en landing Congreso', 'Cambiar banner principal para evento anual NeolCongreso.', 2, 1, 3, 5, 1, 3, 3, 3, 5, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
('TK-2026-017', 'Soporte Planta', 'Renovación de certificado SSL en subdominio interno', 'Vence en 15 días el certificado de checkengine.', 1, 2, 2, 2, 2, 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('TK-2026-018', 'Atención a Clientes', 'Solicitud de histórico de pedidos Q3 2026', 'Generar concentrado en Excel para Farmacias Guadalajara.', 5, 3, 2, 3, 1, 4, 1, 2, 3, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('TK-2026-019', 'Transformación Digital', 'Implementación de Módulo de Reporte de Tickets', 'Crear dashboard ejecutivo con filtros, KPIs, gráficas y exportación Excel/PDF.', 2, 1, 1, 1, 2, 4, 4, 5, 1, NOW(), NOW()),
('TK-2026-020', 'Calidad y Emisiones', 'Validación de bitácora de emisiones ambientales', 'Revisión de fórmulas de cálculo en módulo emisiones.', 5, 5, 2, 4, 1, 1, 1, 5, 5, NOW(), NOW());
