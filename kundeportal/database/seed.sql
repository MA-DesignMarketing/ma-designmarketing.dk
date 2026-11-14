-- MÅ ALDRIG KØRES PÅ LIVE-DATABASEN
-- KUN til en tom lokal/testdatabase. Importér aldrig på produktion.
-- Midlertidig adgangskode for alle tre brugere: SkiftMig!2026
-- Første login kræver en ny adgangskode. Ingen rigtige kundeoplysninger.
SET NAMES utf8mb4;
SET time_zone = '+00:00';
START TRANSACTION;
SET @seed_password = '$2y$10$5vG7iGXh.z7VwI2NgnzQSOS9bGFwNGM4.o62DyxzoAMhLjIGmZ6Wa';
SET @month = DATE_FORMAT(UTC_DATE(), '%Y-%m-01');
SET @last_month = DATE_SUB(@month, INTERVAL 1 MONTH);
SET @previous_month = DATE_SUB(@month, INTERVAL 2 MONTH);

INSERT INTO companies (id, name, cvr, contact_email, approval_enabled, auto_approve_hours) VALUES
(1, 'Studio Glød · testkunde', '00000001', 'kunde1@example.test', 1, 48),
(2, 'Form & Farve · testkunde', '00000002', 'kunde2@example.test', 0, NULL);
UPDATE companies SET contact_name='Sofie',contact_phone='12345678',internal_note='Kun til admin · fiktiv testnote' WHERE id=1;
UPDATE companies SET contact_name='Mikkel',contact_phone='87654321',internal_note='Fiktiv intern designnote' WHERE id=2;
UPDATE companies SET contract_stored_name='eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee.pdf',contract_original_name='Fiktiv testkontrakt.pdf',contract_size=618 WHERE id=1;
INSERT INTO users (id, company_id, role, name, email, password_hash) VALUES
(1, NULL, 'admin', 'Emma', 'info@ma-designmarketing.dk', @seed_password),
(2, 1, 'client', 'Sofie', 'kunde1@example.test', @seed_password),
(3, 2, 'client', 'Mikkel', 'kunde2@example.test', @seed_password);
INSERT INTO company_modules (company_id, module, enabled) VALUES
(1, 'agreement', 1),(1, 'contact', 1),(1, 'brand', 1),(1, 'content_plan', 1),(1, 'content', 1),(1, 'analytics', 1),
(2, 'agreement', 1),(2, 'contact', 1),(2, 'brand', 0),(2, 'content_plan', 0),(2, 'content', 0),(2, 'analytics', 0);
INSERT INTO agreements (company_id, title, description, task_overview, terms_text, latest_invoice_label) VALUES
(1, 'Social Media Management', 'En fast og personlig tilstedeværelse på Instagram.', '10 opslag og 16 stories pr. måned. Planlægning, produktion og opfølgning.', 'Betaling månedsvis forud. Ingen binding og en måneds varsel.', 'Seneste faktura tilføjes her'),
(2, 'Grafisk design · 20 timers klippekort', 'Grafik efter behov til virksomhedens digitale kanaler.', 'Design, tilpasninger og korrektur efter aftale.', '20 timer til 650 kr. pr. time ekskl. moms. Nyt klippekort aftales, før timerne er brugt.', 'Seneste faktura tilføjes her');
INSERT INTO meters (id, company_id, name, unit, quantity, period, rate, source, sort_order) VALUES
(1, 1, 'Opslag', 'opslag', 10, 'monthly', NULL, 'posts', 1),
(2, 1, 'Stories', 'stories', 16, 'monthly', NULL, 'stories', 2),
(3, 2, 'Klippekort', 'timer', 20, 'until_used', 650, 'manual', 1);
INSERT INTO time_entries (meter_id, entry_date, description, amount, created_by) VALUES
(3, DATE_SUB(UTC_DATE(), INTERVAL 20 DAY), 'Design af kampagnegrafik', 6, 1),
(3, DATE_SUB(UTC_DATE(), INTERVAL 10 DAY), 'Skabeloner til sociale medier', 5.5, 1),
(3, UTC_DATE(), 'Korrektur og tilpasninger', 2.5, 1);
INSERT INTO brand_profiles (company_id, brand_analysis, competitor_analysis, target_audience, tone_of_voice, dos, donts) VALUES
(1, 'Et varmt og personligt beauty-studio med fokus på hverdagsvelvære.', 'Konkurrenter fremhæver ofte pris. Vi fremhæver oplevelse og nærvær.', 'Lokale kunder på 25–45 år, der prioriterer selvforkælelse.', 'Venlig, rolig og imødekommende. Skriv i du-form.', 'Fortæl konkrete historier. Vis menneskerne bag.', 'Undgå løfter om garanterede resultater og hårdt salg.'),
(2, 'Farverig designvirksomhed med fokus på kvalitet.', 'Vi prioriterer håndværk og personlig kontakt.', 'Små lokale virksomheder.', 'Tydelig og venlig.', 'Vis processen.', 'Undgå tomme superlativer.');
INSERT INTO personas (company_id, name, description, sort_order) VALUES
(1, 'Den travle hverdag', 'Vil gerne forkæle sig selv, men har begrænset tid.', 1),
(1, 'Den nysgerrige kunde', 'Søger vejledning, før hun bestiller sin første behandling.', 2);
INSERT INTO pillars (id, company_id, name, description, color, sort_order) VALUES
(1, 1, 'Mennesker og hverdag', 'Mød teamet og oplev stemningen.', '#FEA77A', 1),
(2, 1, 'Viden og vejledning', 'Gode råd med faglighed og varme.', '#332620', 2),
(3, 1, 'Behandlinger', 'Indblik i vores behandlinger.', '#AA7560', 3);
INSERT INTO hashtag_sets (company_id, pillar_id, name, hashtags) VALUES
(1, 1, 'Hverdag', '#studiogloed #selvforkælelse #lokalt'),
(1, NULL, 'Generelle', '#beauty #velvære');
INSERT INTO shoot_plans (id, company_id, title, shoot_date, location, description, checklist, status) VALUES
(1, 1, 'Månedens contentdag', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 DAY), 'Hos Studio Glød', 'Foto og video af teamet, lokalerne og en behandling.', 'Klargør lokalet
Find produkter frem
Aftal hvem der er med på billeder', 'shared'),
(2, 1, 'Tidligere shoot', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 DAY), 'Hos Studio Glød', 'Stemningsbilleder til denne måneds opslag.', 'Teamfoto
Detaljer
Lokalet', 'done');
INSERT INTO folders (id,company_id,name,drive_url,shared) VALUES
(1,1,'Månedens materiale','https://drive.google.com/drive/folders/MA_DEMO_MONTH',1),
(2,1,'Ekstra materiale','https://drive.google.com/drive/folders/MA_DEMO_EXTRA',1),
(3,2,'Designmateriale','https://drive.google.com/drive/folders/MA_DEMO_DESIGN',1),
(4,1,'Brandmaterialer','https://drive.google.com/drive/folders/MA_DEMO_BRAND',1);
UPDATE folders SET image_stored_name='aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.png',image_mime='image/png',image_size=719 WHERE id=1;
UPDATE folders SET image_stored_name='bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb.png',image_mime='image/png',image_size=956 WHERE id=2;
UPDATE folders SET image_stored_name='cccccccccccccccccccccccccccccccccccccccccccccccc.png',image_mime='image/png',image_size=721 WHERE id=3;
UPDATE folders SET image_stored_name='dddddddddddddddddddddddddddddddddddddddddddddddd.png',image_mime='image/png',image_size=957 WHERE id=4;
-- Drive-links er fiktive og skal erstattes med kundens faktiske links.
-- Fysiske PNG-testfiler findes i database/fixtures/{company_id}/. Kopiér til storage/uploads/.
INSERT INTO files (id, company_id, folder_id, original_name, stored_name, mime, size, uploaded_by, is_brand_asset) VALUES
(1, 1, 1, 'Stemning.png', '11111111111111111111111111111111.png', 'image/png', 719, 1, 0),
(2, 1, 1, 'Detalje.png', '22222222222222222222222222222222.png', 'image/png', 956, 1, 0),
(3, 1, 4, 'Brandfarve.png', '33333333333333333333333333333333.png', 'image/png', 957, 1, 1),
(4, 2, 3, 'Designfarve.png', '44444444444444444444444444444444.png', 'image/png', 721, 1, 1);
UPDATE files SET client_visible=1;
INSERT INTO posts (id, company_id, title, pillar_id, type, publish_at, caption, hashtags, status, grid_file_id, approved_by, approved_at) VALUES
(1, 1, 'Mød os i studiet', 1, 'post', DATE_ADD(@month, INTERVAL 1 DAY), 'Velkommen indenfor hos os.', '#studiogloed', 'published', 1, 2, DATE_SUB(@month, INTERVAL 1 DAY)),
(2, 1, 'Et øjeblik fra hverdagen', 1, 'story', DATE_ADD(@month, INTERVAL 2 DAY), 'I dag tager vi dig med bag kulissen.', '', 'published', NULL, 2, @month),
(3, 1, 'Tre råd til din rutine', 2, 'carousel', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 4 DAY), 'Små vaner kan gøre en forskel. Her er tre råd til din hverdag.', '#velvære', 'awaiting_approval', 2, NULL, NULL),
(4, 1, 'En rolig stund', 3, 'reel', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY), 'Tid til dig.', '#selvforkælelse', 'changes_requested', 1, NULL, NULL),
(5, 1, 'Månedens idé', 2, 'post', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 DAY), 'En idé til næste måned.', '', 'idea', NULL, NULL, NULL),
(6, 1, 'Sidste måneds favorit', 3, 'post', DATE_ADD(@last_month, INTERVAL 10 DAY), 'Tak for en dejlig måned.', '#studiogloed', 'published', 2, 2, @last_month),
(7, 1, 'Bag kameraet', 1, 'post', DATE_ADD(@last_month, INTERVAL 15 DAY), 'Et glimt fra vores shoot.', '', 'published', 1, 2, @last_month),
(8, 1, 'Dit næste besøg', 3, 'reel', DATE_ADD(@last_month, INTERVAL 20 DAY), 'Vi glæder os til at se dig.', '', 'published', 2, 2, @last_month),
(9, 1, 'Klar til udgivelse', 1, 'post', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 9 DAY), 'Nye øjeblikke fra studiet.', '', 'scheduled', 1, 2, UTC_TIMESTAMP()),
(10, 1, 'En lille guide', 2, 'long_reel', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 12 DAY), 'Vi samler de gode råd.', '', 'in_progress', NULL, NULL, NULL),
(11, 1, 'Godkendt fortælling', 3, 'story', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 3 DAY), 'En god start på dagen.', '', 'approved', NULL, 2, UTC_TIMESTAMP());
INSERT INTO post_files (post_id, file_id, company_id, position) VALUES
(1,1,1,0),(3,2,1,0),(3,1,1,1),(4,1,1,0),(6,2,1,0),(7,1,1,0),(8,2,1,0),(9,1,1,0);
INSERT INTO comments (company_id, subject_type, subject_id, user_id, body) VALUES
(1, 'post', 4, 2, 'Kan vi gøre teksten lidt mere personlig?'),
(1, 'post', 4, 1, 'Ja, jeg tilpasser teksten og sender den til dig igen.'),
(1, 'shoot_plan', 1, 2, 'Vi har gjort produkterne klar til shootet.');
INSERT INTO messages (company_id, user_id, body, read_by_admin_at, read_by_client_at) VALUES
(1, 1, 'Velkommen i portalen, Sofie. Her samler vi vores samarbejde.', UTC_TIMESTAMP(), NULL),
(1, 2, 'Tak, Emma. Jeg glæder mig til at komme i gang.', NULL, UTC_TIMESTAMP()),
(2, 1, 'Velkommen, Mikkel. Du kan følge forbruget på dit klippekort her.', UTC_TIMESTAMP(), NULL);
INSERT INTO monthly_reports (id, company_id, month, followers, reach, impressions, likes, comments, saves, shares, profile_visits, link_clicks, went_well, learned, next_month, published) VALUES
(1, 1, @previous_month, 950, 4200, 6100, 180, 21, 35, 18, 220, 42, 'Portrætter skabte gode samtaler.', 'Korte tekster virkede godt.', 'Vi tester flere guides.', 1),
(2, 1, @last_month, 1010, 5100, 7400, 230, 30, 48, 25, 280, 57, 'Guides blev gemt og delt.', 'Kunderne vil gerne se hverdagen.', 'Vi fortæller flere personlige historier.', 1),
(3, 1, @month, 1025, 2100, 3000, 110, 15, 20, 12, 130, 20, 'Foreløbigt gode reaktioner.', 'Vi følger udviklingen.', 'Planen opdateres ved månedens slutning.', 0);
INSERT INTO report_top_posts (report_id, post_id, company_id, rank) VALUES
(2,6,1,1),(2,7,1,2),(2,8,1,3);
COMMIT;

-- Kalenderfarver til de to fiktive testkunder.
UPDATE companies SET color = '#A65D3B' WHERE id = 1;
UPDATE companies SET color = '#577C68' WHERE id = 2;


-- Fiktive forespørgsler, som kun indsættes i en tom testdatabase.
INSERT INTO leads (id,source,service,company_name,contact_name,email,phone,profile,message,details,estimated_price,transport_price,transport_km,postal_code,status,internal_note,consent_at,status_changed_at) VALUES
(1,'prisberegner','social-media','Auralilja · forespørgsel','Laura','laura@example.test','11223344','@auralilja','Vi vil gerne have hjælp til en fast indholdsplan.',JSON_OBJECT('posts_per_month',12,'stories_per_month',20,'content_option','maanedlig'),10900,NULL,NULL,NULL,'new','',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(2,'prisberegner','grafisk-design','Lille Atelier · forespørgsel','Nanna','nanna@example.test','','www.example.test','Vi ønsker et klippekort på 10 timer.',JSON_OBJECT('hours',10),5800,NULL,NULL,NULL,'contacted','Har aftalt en indledende samtale.',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(3,'prisberegner','content-creation','Kystværk · forespørgsel','Jonas','jonas@example.test','22334455','','Vi ønsker et shoot på 3 timer i Køge.',JSON_OBJECT('hours',3,'postal_code','4600'),6000,500,31,'4600','offer_sent','Husk at bekræfte transporten i tilbuddet.',UTC_TIMESTAMP(),UTC_TIMESTAMP());
INSERT INTO lead_status_log (lead_id,status,changed_at) VALUES
(1,'new',UTC_TIMESTAMP()),(2,'new',UTC_TIMESTAMP()-INTERVAL 1 DAY),(2,'contacted',UTC_TIMESTAMP()),
(3,'new',UTC_TIMESTAMP()-INTERVAL 2 DAY),(3,'contacted',UTC_TIMESTAMP()-INTERVAL 1 DAY),(3,'offer_sent',UTC_TIMESTAMP());

-- Brandbog-demo: kun til nye, tomme testdatabaser. Billeder kopieres fra database/brand-fixtures/.
START TRANSACTION;
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1001,1,'Abstrakt brandillustration 1.png','32061b92dbe2cda8ffe89746fbf880cd1e8b700dbff9d808.png','image/png',7005);
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1002,1,'Abstrakt brandillustration 2.png','e55c16abdf4224df2806dc9466ac82499752628a312bcc08.png','image/png',7004);
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1003,1,'Abstrakt brandillustration 3.png','c900d7602826cc56610e0ed9a2d3edaa25955fb6ad300233.png','image/png',7007);
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1004,1,'Abstrakt brandillustration 4.png','74fbb64f797198d8980d998ca6733823a9ad767d86b40828.png','image/png',6993);
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1005,1,'Abstrakt brandillustration 5.png','3260ea30d87b8aba3ae0e573848328374a53595f3f69edce.png','image/png',7012);
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1006,1,'Abstrakt brandillustration 6.png','94eb5e33302f26ed83883b333285cae22b60d2fe54895e43.png','image/png',7008);
INSERT INTO brand_files (id,company_id,original_name,stored_name,mime,size) VALUES (1007,1,'Abstrakt brandillustration 7.png','ff235a54e2aaba52490a4cf4383dee1032b58946925d5c64.png','image/png',7008);
INSERT INTO moodboard_images (company_id,name,file_id,sort_order) VALUES (1,'Varmt lys',1001,1);
INSERT INTO moodboard_images (company_id,name,file_id,sort_order) VALUES (1,'Organiske former',1002,2);
INSERT INTO moodboard_images (company_id,name,file_id,sort_order) VALUES (1,'Naturlig balance',1003,3);
INSERT INTO moodboard_images (company_id,name,file_id,sort_order) VALUES (1,'Bløde flader',1004,4);
INSERT INTO moodboard_images (company_id,name,file_id,sort_order) VALUES (1,'Rolige kontraster',1005,5);
INSERT INTO brand_colors (company_id,name,color,sort_order) VALUES (1,'Fersken','#FEA77A',1);
INSERT INTO brand_colors (company_id,name,color,sort_order) VALUES (1,'Mørk kakao','#332620',2);
INSERT INTO brand_colors (company_id,name,color,sort_order) VALUES (1,'Creme','#FFF8F3',3);
INSERT INTO brand_colors (company_id,name,color,sort_order) VALUES (1,'Salvie','#879780',4);
INSERT INTO brand_colors (company_id,name,color,sort_order) VALUES (1,'Ler','#A47460',5);
INSERT INTO brand_fonts (company_id,name,description,google_family,sort_order) VALUES (1,'Playfair Display','Overskrifter og korte, stemningsfulde citater.','Playfair Display',1);
INSERT INTO brand_fonts (company_id,name,description,google_family,sort_order) VALUES (1,'Montserrat','Brødtekst, knapper og praktisk information.','Montserrat',2);
INSERT INTO brand_fonts (company_id,name,description,google_family,sort_order) VALUES (1,'Lora','Redaktionelle detaljer og udvalgte fremhævelser.','Lora',3);
INSERT INTO competitors (company_id,name,description,strengths,weaknesses,url,featured,sort_order) VALUES (1,'Velværerummet','Roligt lokalt behandlingssted med fokus på klassiske behandlinger.','Tydelig booking og høj genkendelighed.','Kommunikationen er upersonlig og viser sjældent hverdagen.','https://example.com',1,1);
INSERT INTO competitors (company_id,name,description,strengths,weaknesses,url,featured,sort_order) VALUES (1,'Hudatelieret','Fagligt beauty-studio med en aktiv Instagram-profil.','Stærke guides og konkrete råd om hudpleje.','Mange tekniske ord gør det svært for nye kunder at følge med.','https://example.com',1,2);
INSERT INTO competitors (company_id,name,description,strengths,weaknesses,url,featured,sort_order) VALUES (1,'Ro & Ritual','Fiktivt wellness-koncept med fokus på pauser i hverdagen.','','','https://example.com',0,3);
INSERT INTO competitors (company_id,name,description,strengths,weaknesses,url,featured,sort_order) VALUES (1,'Nærvær Studio','Fiktiv lokal konkurrent med fleksible behandlingstider.','','','https://example.com',0,4);
UPDATE brand_profiles SET visual_intro='Et varmt, roligt og sanseligt univers. Naturlige toner, bløde former og luft giver plads til faglighed og personlighed.',audience_details='{"age": "25–45 år", "gender": "Alle køn, med overvægt af kvinder", "lives": "Aarhus og opland", "works": "Lokalt eller i centrum", "values": "Tryghed, kvalitet og nærvær", "attitudes": "Vil have ærlige råd frem for hurtige løfter", "lifestyle": "En aktiv hverdag med plads til små pauser", "dreams": "Mere ro og bedre rutiner", "personality": "Nysgerrig, omsorgsfuld og kvalitetsbevidst", "buying_habits": "Booker online efter at have læst anmeldelser", "brand_loyalty": "Bliver ved, når relationen og kvaliteten er god", "usage_patterns": "Regelmæssige behandlinger hver 6.–8. uge", "channels": "Instagram, Google og nyhedsbreve"}',dos='Skriv i du-form og giv konkrete råd.\nVis små øjeblikke fra hverdagen.\nForklar faglige begreber i et enkelt sprog.',donts='Undgå garantier om resultater.\nUndgå pres, før/efter-løfter og hårdt salg.' WHERE company_id=1;
UPDATE personas SET name='Sofie – den travle hverdag',details='{"age": "34 år", "gender": "Kvinde", "lives": "Risskov", "works": "Projektleder i Aarhus", "values": "Tid, balance og god service", "attitudes": "Vil forstå behandlingen før hun booker", "lifestyle": "Arbejde, familieliv og gåture", "dreams": "Et fast pusterum i kalenderen", "personality": "Praktisk, varm og grundig", "buying_habits": "Booker faste tider via mobilen om aftenen", "brand_loyalty": "Høj, når oplevelsen er stabil", "usage_patterns": "Behandling hver 6. uge", "channels": "Instagram og Google Maps"}',file_id=1005 WHERE company_id=1 AND sort_order=1;
UPDATE personas SET name='Ida – den nysgerrige kunde',details='{"age": "27 år", "gender": "Kvinde", "lives": "Aarhus C", "works": "Grafisk designer i centrum", "values": "Ægthed, læring og gennemsigtighed", "attitudes": "Søger vejledning uden salgspres", "lifestyle": "Kreative projekter, yoga og cafébesøg", "dreams": "En enkel hudplejerutine der passer til hende", "personality": "Nysgerrig, visuel og eftertænksom", "buying_habits": "Sammenligner profiler og gemmer opslag før booking", "brand_loyalty": "Vokser med god personlig rådgivning", "usage_patterns": "Første behandling efterfulgt af et tilpasset forløb", "channels": "Instagram Reels, Stories og Google"}',file_id=1006 WHERE company_id=1 AND sort_order=2;
UPDATE pillars SET examples='En dag i studiet, præsentation af teamet og små kundeøjeblikke.' WHERE id=1;
UPDATE pillars SET examples='Tre rolige tips, svar på spørgsmål og forklaring af en behandling.' WHERE id=2;
UPDATE pillars SET examples='Behandlingsguide, forberedelse og praktisk information om booking.' WHERE id=3;
UPDATE hashtag_sets SET description='Bruges til team, studieliv og lokale historier.',sort_order=1 WHERE company_id=1 AND name='Hverdag';
UPDATE hashtag_sets SET description='Den faste base på tværs af temaer.',sort_order=2 WHERE company_id=1 AND name='Generelle';
INSERT INTO hashtag_sets (company_id,pillar_id,name,hashtags,description,sort_order) VALUES (1,2,'Viden','#hudplejetips #beautyviden #studiogloed','Kobles til faglige guides og gode råd.',3);
INSERT INTO brand_materials (company_id,name,description,url,file_id,sort_order) VALUES (1,'Logopakke','Fiktivt eksempel på en delt logopakke. Erstat linket med kundens mappe.','https://drive.google.com/drive/folders/DEMO-BRAND-LOGO',NULL,1),(1,'Visuel reference','Neutral illustration til test af download.','',1001,2);
UPDATE brand_profiles SET brand_analysis='',competitor_analysis='',tone_of_voice='',dos='',donts='',visual_intro='Et farverigt udtryk med fokus på enkelt håndværk.' WHERE company_id=2;
COMMIT;
