ALTER TABLE categories
  ADD COLUMN parent_id BIGINT UNSIGNED NULL AFTER id,
  ADD INDEX idx_categories_parent_sort (parent_id, sort_order, name),
  ADD CONSTRAINT fk_categories_parent
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL;

INSERT IGNORE INTO categories (name,slug,parent_id,sort_order) VALUES
('محصولات بهداشتی','health-products',NULL,1),
('لوازم آرایشی','makeup-products',NULL,2);

SET @health_id = (SELECT id FROM categories WHERE slug='health-products' LIMIT 1);
SET @makeup_id = (SELECT id FROM categories WHERE slug='makeup-products' LIMIT 1);

INSERT IGNORE INTO categories (name,slug,parent_id,sort_order) VALUES
('مراقبت از پوست','skin-care',@health_id,1),
('مراقبت از مو','hair-care',@health_id,2),
('مراقبت از چشم','eye-care',@health_id,3),
('مراقبت از لب','lip-care',@health_id,4),
('مراقبت و بهداشت بدن','body-care-group',@health_id,5),
('آرایش صورت','face-makeup',@makeup_id,1),
('آرایش لب','lip-makeup',@makeup_id,2),
('آرایش چشم','eye-makeup',@makeup_id,3),
('ست‌های آرایشی','makeup-sets',@makeup_id,4);

SET @skin_id = (SELECT id FROM categories WHERE slug='skin-care' LIMIT 1);
SET @hair_id = (SELECT id FROM categories WHERE slug='hair-care' LIMIT 1);
SET @eye_id = (SELECT id FROM categories WHERE slug='eye-care' LIMIT 1);
SET @lip_id = (SELECT id FROM categories WHERE slug='lip-care' LIMIT 1);
SET @body_id = (SELECT id FROM categories WHERE slug='body-care-group' LIMIT 1);
SET @face_makeup_id = (SELECT id FROM categories WHERE slug='face-makeup' LIMIT 1);
SET @lip_makeup_id = (SELECT id FROM categories WHERE slug='lip-makeup' LIMIT 1);
SET @eye_makeup_id = (SELECT id FROM categories WHERE slug='eye-makeup' LIMIT 1);

UPDATE categories SET parent_id=@skin_id WHERE name IN ('شوینده صورت','سرم و محصولات درمانی','ضدآفتاب','مرطوب‌کننده','ماسک و لایه‌بردار','آرایش و پاک‌کننده') AND parent_id IS NULL;
UPDATE categories SET parent_id=@eye_id WHERE name='دور چشم' AND parent_id IS NULL;
UPDATE categories SET parent_id=@body_id WHERE name='مراقبت بدن' AND parent_id IS NULL;

INSERT IGNORE INTO categories (name,slug,parent_id,sort_order) VALUES
('پاک‌کننده آرایش','makeup-remover',@skin_id,7),
('میسلار واتر','micellar-water',@skin_id,8),
('تونر','toner',@skin_id,9),
('ضدجوش','acne-care',@skin_id,10),
('کرم دور چشم','eye-cream',@eye_id,1),
('سرم دور چشم','eye-serum',@eye_id,2),
('شامپو','shampoo',@hair_id,1),
('کرم مو','hair-cream',@hair_id,2),
('روغن مو','hair-oil',@hair_id,3),
('ماسک مو','hair-mask',@hair_id,4),
('اسپری مو','hair-spray',@hair_id,5),
('نرم‌کننده مو','hair-conditioner',@hair_id,6),
('حالت‌دهنده مو','hair-styling',@hair_id,7),
('بالم لب','lip-balm',@lip_id,1),
('ماسک و اسکراب لب','lip-mask-scrub',@lip_id,2),
('شوینده بدن','body-wash',@body_id,1),
('لوسیون بدن','body-lotion',@body_id,2),
('اسکراب بدن','body-scrub',@body_id,3),
('کرم پودر','foundation',@face_makeup_id,1),
('کانسیلر','concealer',@face_makeup_id,2),
('پرایمر','primer',@face_makeup_id,3),
('رژگونه','blush',@face_makeup_id,4),
('کانتور و هایلایتر','contour-highlighter',@face_makeup_id,5),
('فیکساتور','setting-spray',@face_makeup_id,6),
('رژ لب','lipstick',@lip_makeup_id,1),
('لیپ گلاس','lip-gloss',@lip_makeup_id,2),
('ریمل','mascara',@eye_makeup_id,1),
('سایه چشم','eyeshadow',@eye_makeup_id,2);
