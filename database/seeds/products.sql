INSERT INTO products (slug,name,description,price) VALUES
('dot-grid-notebook','Dot Grid Notebook','A clothbound notebook with dotted pages for sketches, lists and daily notes.',85000),
('brass-pen','Brass Ballpoint Pen','A solid brass barrel with a balanced grip and smooth black ink.',145000),
('desk-mat','Felt Desk Mat','Soft charcoal felt gives your keyboard and mouse a quiet landing.',195000),
('ceramic-cup','Ceramic Pen Cup','A glazed stoneware vessel for the tools you reach for most.',95000),
('binder-clips','Brass Binder Clips','A set of six polished brass clips for sorting loose pages.',45000),
('weekly-planner','Weekly Desk Planner','An undated tear-off pad with space for a full week of plans.',70000),
('tape-dispenser','Oak Tape Dispenser','A weighted oak base keeps paper tape close at hand.',165000),
('desk-tray','Walnut Desk Tray','A shallow walnut tray for keys, clips and everyday essentials.',175000)
ON DUPLICATE KEY UPDATE slug = products.slug;
