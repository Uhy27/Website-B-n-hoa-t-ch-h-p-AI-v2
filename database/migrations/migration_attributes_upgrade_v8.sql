-- ============================================================================
-- BLOOMORA - DYNAMIC PRODUCT ATTRIBUTES UPGRADE (MIGRATION v8)
-- Nâng cấp trên hệ thống bảng hiện có: attributes, attribute_options,
-- product_type_attributes, product_attribute_values, product_variants.
-- An toàn, Idempotent, không xóa hoặc làm mất dữ liệu 80 sản phẩm hiện tại.
-- ============================================================================

USE `bloomora_db`;

-- 1. Mở rộng `attributes`: thêm kiểu dữ liệu `color`, cột `attribute_group` và `sort_order`
ALTER TABLE `attributes`
  MODIFY COLUMN `data_type` ENUM(
    'text','number','decimal','boolean','select','multi_select','color','date','textarea','dimension','image'
  ) NOT NULL DEFAULT 'text';

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attributes' AND COLUMN_NAME='attribute_group');
SET @sql := IF(@col=0, "ALTER TABLE `attributes` ADD COLUMN `attribute_group` VARCHAR(80) NOT NULL DEFAULT 'general' AFTER `data_type`", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attributes' AND COLUMN_NAME='sort_order');
SET @sql := IF(@col=0, 'ALTER TABLE `attributes` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `is_active`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attributes' AND INDEX_NAME='idx_attributes_group_sort');
SET @sql := IF(@idx=0, 'ALTER TABLE `attributes` ADD INDEX `idx_attributes_group_sort` (`attribute_group`, `sort_order`, `id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Mở rộng `attribute_options`: thêm `color_hex` cho kiểu `color` và lựa chọn màu
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='attribute_options' AND COLUMN_NAME='color_hex');
SET @sql := IF(@col=0, 'ALTER TABLE `attribute_options` ADD COLUMN `color_hex` VARCHAR(20) NULL AFTER `option_value`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. Mở rộng `product_type_attributes`: thêm `is_variant` phân biệt thuộc tính mô tả vs tạo biến thể
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='product_type_attributes' AND COLUMN_NAME='is_variant');
SET @sql := IF(@col=0, 'ALTER TABLE `product_type_attributes` ADD COLUMN `is_variant` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_filterable`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA='bloomora_db' AND TABLE_NAME='product_type_attributes' AND INDEX_NAME='idx_pta_variant');
SET @sql := IF(@idx=0, 'ALTER TABLE `product_type_attributes` ADD INDEX `idx_pta_variant` (`product_type_id`, `is_variant`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 4. Phân nhóm hợp lý cho các thuộc tính hiện có & gán thứ tự mặc định theo id nếu sort_order = 0
UPDATE `attributes` SET `sort_order` = `id` WHERE `sort_order` = 0;

UPDATE `attributes` SET `attribute_group` = 'floral'
WHERE `code` IN ('primary_flower','secondary_flower','flower_type','flower_cultivar','orchid_variety','stem_count','branch_count','pot_count','bloom_stage');

UPDATE `attributes` SET `attribute_group` = 'appearance'
WHERE `code` IN ('dominant_color','design_style','bouquet_style','arrangement_facing','box_style','box_arrangement','vase_style','vase_arrangement','stand_tiers','stand_structure','toy_style','card_theme','card_design_style');

UPDATE `attributes` SET `attribute_group` = 'packaging'
WHERE `code` IN ('wrapping_material','wrapping_color','ribbon_type','basket_material','basket_color','decor_accessories','box_material','box_color','vase_material','vase_color','includes_vase','frame_material','pot_material','pot_style','packaging_spec','combo_packaging','material','accessory_type');

UPDATE `attributes` SET `attribute_group` = 'specification'
WHERE `code` IN ('dimensions','overall_height_cm','overall_width_cm','basket_size','box_size','vase_height_cm','vase_diameter_cm','wreath_diameter_cm','pot_size','stem_length_cm','toy_height_cm','card_size','char_limit','sale_unit','usage_purpose','acc_unit');

UPDATE `attributes` SET `attribute_group` = 'policy'
WHERE `code` IN ('banner_template','combo_substitution','allow_custom_message');

-- 5. Bổ sung mã màu hex cho các option của thuộc tính `dominant_color`
UPDATE `attribute_options` ao
INNER JOIN `attributes` a ON a.id = ao.attribute_id AND a.code = 'dominant_color'
SET ao.color_hex = CASE ao.option_value
  WHEN 'do' THEN '#DC2626'
  WHEN 'hong' THEN '#F472B6'
  WHEN 'vang' THEN '#FACC15'
  WHEN 'cam' THEN '#FB923C'
  WHEN 'trang' THEN '#FFFFFF'
  WHEN 'tim' THEN '#A855F7'
  WHEN 'xanh' THEN '#38BDF8'
  WHEN 'pastel' THEN '#FBCFE8'
  ELSE ao.color_hex
END
WHERE ao.color_hex IS NULL;

-- 6. Bổ sung thuộc tính `size_tier` (Kích thước / Phiên bản) hỗ trợ tạo biến thể S / M / L nếu chưa tồn tại
INSERT INTO `attributes` (`name`, `code`, `data_type`, `attribute_group`, `unit`, `description`, `is_filterable`, `is_active`, `sort_order`)
SELECT 'Kích thước / Phiên bản', 'size_tier', 'select', 'variant', NULL, 'Kích thước tiêu chuẩn dùng để phân chia biến thể S / M / L', 1, 1, 14
WHERE NOT EXISTS (SELECT 1 FROM `attributes` WHERE `code` = 'size_tier');

SET @sizeTierId := (SELECT id FROM `attributes` WHERE `code` = 'size_tier' LIMIT 1);

INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size S', 'S', 1, 1 WHERE @sizeTierId IS NOT NULL;
INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size M', 'M', 2, 1 WHERE @sizeTierId IS NOT NULL;
INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size L', 'L', 3, 1 WHERE @sizeTierId IS NOT NULL;
INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size VIP', 'VIP', 4, 1 WHERE @sizeTierId IS NOT NULL;

-- Gán `size_tier` làm thuộc tính biến thể (tùy chọn, không bắt buộc) cho các loại hoa phổ biến
INSERT IGNORE INTO `product_type_attributes`
  (`product_type_id`, `attribute_id`, `is_required`, `is_filterable`, `is_variant`, `is_visible`, `sort_order`, `default_value`)
SELECT pt.id, @sizeTierId, 0, 1, 1, 1, 15, NULL
FROM `product_types` pt
WHERE pt.code IN ('bouquet','basket','box','stand','orchid_pot') AND @sizeTierId IS NOT NULL;
