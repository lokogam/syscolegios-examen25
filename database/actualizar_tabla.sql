-- Script complementario para actualizar estructura de notasa25
-- Este script se ejecuta automáticamente si faltan columnas

-- Agregar columna de promedio si no existe
ALTER TABLE `notasa25` 
ADD COLUMN IF NOT EXISTS `promedio` FLOAT NOT NULL DEFAULT 0 AFTER `nota7`;

-- Agregar columna de fecha de ingreso si no existe
ALTER TABLE `notasa25` 
ADD COLUMN IF NOT EXISTS `fecha_ingreso` DATE NULL AFTER `promedio`;

-- Actualizar valores por defecto para notas existentes
UPDATE `notasa25` SET 
    `nota3` = COALESCE(`nota3`, 0),
    `nota4` = COALESCE(`nota4`, 0),
    `nota5` = COALESCE(`nota5`, 0),
    `nota6` = COALESCE(`nota6`, 0),
    `nota7` = COALESCE(`nota7`, 0)
WHERE `codigo` IS NOT NULL;

-- Calcular promedio para registros existentes donde no esté calculado
UPDATE `notasa25` SET 
    `promedio` = ROUND(
        (COALESCE(`nota1`,0) + COALESCE(`nota2`,0) + COALESCE(`nota3`,0) + 
         COALESCE(`nota4`,0) + COALESCE(`nota5`,0) + COALESCE(`nota6`,0) + COALESCE(`nota7`,0)) / 
        (CASE WHEN `nota1` > 0 THEN 1 ELSE 0 END +
         CASE WHEN `nota2` > 0 THEN 1 ELSE 0 END +
         CASE WHEN `nota3` > 0 THEN 1 ELSE 0 END +
         CASE WHEN `nota4` > 0 THEN 1 ELSE 0 END +
         CASE WHEN `nota5` > 0 THEN 1 ELSE 0 END +
         CASE WHEN `nota6` > 0 THEN 1 ELSE 0 END +
         CASE WHEN `nota7` > 0 THEN 1 ELSE 0 END), 1)
WHERE `promedio` = 0 AND (
    `nota1` > 0 OR `nota2` > 0 OR `nota3` > 0 OR `nota4` > 0 OR 
    `nota5` > 0 OR `nota6` > 0 OR `nota7` > 0
);