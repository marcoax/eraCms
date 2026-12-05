-- Run once on an existing installation with writes paused.
START TRANSACTION;

DELETE a FROM product_attributes AS a
LEFT JOIN product_attribute_groups AS g ON g.id = a.product_attribute_group_id
WHERE g.id IS NULL;

DELETE p FROM product_attribute_product_variant AS p
LEFT JOIN product_attributes AS a ON a.id = p.product_attribute_id
WHERE a.id IS NULL;

COMMIT;

ALTER TABLE `product_attributes`
  ADD CONSTRAINT `product_attributes_group_fk` FOREIGN KEY (`product_attribute_group_id`) REFERENCES `product_attribute_groups` (`id`) ON DELETE CASCADE;

ALTER TABLE `product_attribute_product_variant`
  ADD CONSTRAINT `product_attribute_variant_attribute_fk` FOREIGN KEY (`product_attribute_id`) REFERENCES `product_attributes` (`id`) ON DELETE CASCADE;
