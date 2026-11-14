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
INSERT INTO leads (id,source,company_name,contact_name,email,phone,profile,message,posts_per_month,stories_per_month,content_option,estimated_price,status,internal_note,consent_at,status_changed_at) VALUES
(1,'social-media-management','Auralilja · forespørgsel','Laura','laura@example.test','11223344','@auralilja','Vi vil gerne have hjælp til en fast indholdsplan.',12,20,'maanedlig',10900,'new','',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(2,'social-media-management','Lille Atelier · forespørgsel','Nanna','nanna@example.test','','www.example.test','Vi leverer selv billeder.',8,10,'selv',4600,'contacted','Har aftalt en indledende samtale.',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(3,'social-media-management','Kystværk · forespørgsel','Jonas','jonas@example.test','22334455','','Afventer et tilbud på samarbejdet.',10,16,'tilkoeb',6450,'offer_sent','Tilbud er sendt.',UTC_TIMESTAMP(),UTC_TIMESTAMP());
INSERT INTO lead_status_log (lead_id,status,changed_at) VALUES
(1,'new',UTC_TIMESTAMP()),(2,'new',UTC_TIMESTAMP()-INTERVAL 1 DAY),(2,'contacted',UTC_TIMESTAMP()),
(3,'new',UTC_TIMESTAMP()-INTERVAL 2 DAY),(3,'contacted',UTC_TIMESTAMP()-INTERVAL 1 DAY),(3,'offer_sent',UTC_TIMESTAMP());
