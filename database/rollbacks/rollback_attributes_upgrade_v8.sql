-- ============================================================================
-- ROLLBACK MIGRATION v8 - DYNAMIC PRODUCT ATTRIBUTES UPGRADE
-- Gỡ bỏ an toàn các cột/index mới mà không xóa dữ liệu sản phẩm cũ.
-- ============================================================================

USE `bloomora_db`;

-- Gỡ liên kết và thuộc tính `size_tier` nếu vừa được thêm bởi v8
DELETE pta FROM `product_type_attributes` pta
INNER JOIN `attributes` a ON a.id = pta.attribute_id
WHERE a.code = 'size_tier';

DELETE FROM `attributes` WHERE `code` = 'size_tier';

-- Gỡ `is_variant` trên `product_type_attributes`
SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='product_type_attributes' AND INDEX_NAME='idx_pta_variant');
SET @sql := IF(@idx>0, 'ALTER TABLE `product_type_attributes` DROP INDEX `idx_pta_variant`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='product_type_attributes' AND COLUMN_NAME='is_variant');
SET @sql := IF(@col>0, 'ALTER TABLE `product_type_attributes` DROP COLUMN `is_variant`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Gỡ `color_hex` trên `attribute_options`
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attribute_options' AND COLUMN_NAME='color_hex');
SET @sql := IF(@col>0, 'ALTER TABLE `attribute_options` DROP COLUMN `color_hex`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Gỡ index & các cột mới trên `attributes`
SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attributes' AND INDEX_NAME='idx_attributes_group_sort');
SET @sql := IF(@idx>0, 'ALTER TABLE `attributes` DROP INDEX `idx_attributes_group_sort`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attributes' AND COLUMN_NAME='sort_order');
SET @sql := IF(@col>0, 'ALTER TABLE `attributes` DROP COLUMN `sort_order`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attributes' AND COLUMN_NAME='attribute_group');
SET @sql := IF(@col>0, 'ALTER TABLE `attributes` DROP COLUMN `attribute_group`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

ALTER TABLE `attributes`
  MODIFY COLUMN `data_type` ENUM(
    'text','number','decimal','boolean','select','multi_select','date','textarea','dimension','image'
  ) NOT NULL DEFAULT 'text';
