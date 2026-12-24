-- ── Movimientos de caja: ingresos, costos y gastos por repartidor ───────────
-- El endpoint api/movimientos.php crea esta tabla automáticamente la primera
-- vez. Ejecuta este archivo manualmente si el usuario de la base de datos no
-- tiene permiso de CREATE.

CREATE TABLE IF NOT EXISTS movimientos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    id_repartidor INT NOT NULL,
    tipo          ENUM('ingreso','costo','gasto') NOT NULL,
    concepto      VARCHAR(160) NOT NULL,
    monto         DECIMAL(12,2) NOT NULL,
    id_pedido     INT NULL,
    fecha         DATE NOT NULL,
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mov_repartidor_fecha (id_repartidor, fecha),
    INDEX idx_mov_tipo_fecha (tipo, fecha),
    INDEX idx_mov_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
