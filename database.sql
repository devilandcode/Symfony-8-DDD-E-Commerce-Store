-- -------------------------------------------------------------
-- TablePlus 27.4.0(854)
--
-- https://tableplus.com/
--
-- Database: hv-store
-- Generation Time: 2026-12-09 15:11:17.6320
-- -------------------------------------------------------------


DROP TABLE IF EXISTS "public"."doctrine_migration_versions";
-- Table Definition
CREATE TABLE "public"."doctrine_migration_versions" (
    "version" varchar(191) NOT NULL,
    "executed_at" timestamp(0) DEFAULT NULL::timestamp without time zone,
    "execution_time" int4,
    PRIMARY KEY ("version")
);

DROP TABLE IF EXISTS "public"."user";
-- Table Definition
CREATE TABLE "public"."user" (
    "id" int8 NOT NULL,
    "name" varchar(255) NOT NULL,
    "surname" varchar(255) DEFAULT NULL::character varying,
    "email" varchar(255) NOT NULL,
    "email_verified_at" timestamp(0) DEFAULT NULL::timestamp without time zone,
    "password" varchar(255) NOT NULL,
    "role" varchar(255) NOT NULL,
    "status" varchar(255) DEFAULT NULL::character varying,
    "phone" varchar(255) DEFAULT NULL::character varying,
    "verify_token" varchar(255) DEFAULT NULL::character varying,
    "verify_token_expire" timestamp(0) DEFAULT NULL::timestamp without time zone,
    "remember_token" varchar(255) DEFAULT NULL::character varying,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."messenger_messages";
-- Table Definition
CREATE TABLE "public"."messenger_messages" (
    "id" int8 NOT NULL,
    "body" text NOT NULL,
    "headers" text NOT NULL,
    "queue_name" varchar(190) NOT NULL,
    "created_at" timestamp(0) NOT NULL,
    "available_at" timestamp(0) NOT NULL,
    "delivered_at" timestamp(0) DEFAULT NULL::timestamp without time zone,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."store_settings";
-- Table Definition
CREATE TABLE "public"."store_settings" (
    "id" int8 NOT NULL,
    "section_key" varchar(32) NOT NULL,
    "payload" json NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."page";
-- Table Definition
CREATE TABLE "public"."page" (
    "id" int8 NOT NULL,
    "title" varchar(255) NOT NULL,
    "slug" varchar(255) NOT NULL,
    "h1" varchar(255) DEFAULT NULL::character varying,
    "description" text,
    "content" text,
    "seo_title" varchar(255) DEFAULT NULL::character varying,
    "seo_description" text,
    "pos" int4 NOT NULL DEFAULT 0,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."category_characteristic";
-- Table Definition
CREATE TABLE "public"."category_characteristic" (
    "id" int8 NOT NULL,
    "category_id" int8 NOT NULL,
    "characteristic_id" int8 NOT NULL,
    "in_filter" bool NOT NULL DEFAULT false,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."characteristic";
-- Table Definition
CREATE TABLE "public"."characteristic" (
    "id" int8 NOT NULL,
    "title" varchar(255) NOT NULL,
    "measure" varchar(255) DEFAULT NULL::character varying,
    "pos" int4 NOT NULL DEFAULT 0,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."category";
-- Table Definition
CREATE TABLE "public"."category" (
    "id" int8 NOT NULL,
    "title" varchar(255) NOT NULL,
    "slug" varchar(255) NOT NULL,
    "parent_id" int8,
    "h1" varchar(255) DEFAULT NULL::character varying,
    "level" int4 NOT NULL DEFAULT 0,
    "description" text,
    "content" text,
    "seo_title" varchar(255) DEFAULT NULL::character varying,
    "seo_description" text,
    "pos" int4 NOT NULL DEFAULT 0,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."site_menu";
-- Table Definition
CREATE TABLE "public"."site_menu" (
    "id" int8 NOT NULL,
    "parent_id" int8,
    "title" varchar(255) NOT NULL,
    "slug" varchar(255) NOT NULL,
    "has_slug" bool NOT NULL DEFAULT true,
    "pos" int4 NOT NULL DEFAULT 0,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."cart_item";
-- Table Definition
CREATE TABLE "public"."cart_item" (
    "id" int8 NOT NULL,
    "cart_id" int8 NOT NULL,
    "product_id" int8 NOT NULL,
    "quantity" int4 NOT NULL CHECK (quantity > 0),
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."product_characteristic";
-- Table Definition
CREATE TABLE "public"."product_characteristic" (
    "id" int8 NOT NULL,
    "product_id" int8 NOT NULL,
    "characteristic_id" int8 NOT NULL,
    "characteristic_value" text NOT NULL CHECK (length(TRIM(BOTH FROM characteristic_value)) > 0),
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."product";
-- Table Definition
CREATE TABLE "public"."product" (
    "id" int8 NOT NULL,
    "category_id" int8 NOT NULL,
    "brand_id" int8 NOT NULL,
    "title" varchar(255) NOT NULL,
    "slug" varchar(255) NOT NULL CHECK ((slug)::text <> ''::text),
    "h1" varchar(255) DEFAULT NULL::character varying,
    "description" text,
    "price_minor" int8 NOT NULL CHECK (price_minor >= 0),
    "old_price_minor" int8,
    "currency_code" varchar(3) NOT NULL CHECK ((currency_code)::text ~ '^[A-Z]{3}$'::text),
    "balance" int4 NOT NULL DEFAULT 0 CHECK (balance >= 0),
    "image" varchar(255) DEFAULT NULL::character varying,
    "add_images" json,
    "seo_title" varchar(255) DEFAULT NULL::character varying,
    "seo_description" text,
    "pos" int4 NOT NULL DEFAULT 0,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    "is_new" bool NOT NULL DEFAULT false,
    "is_hit" bool NOT NULL DEFAULT false,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."brand";
-- Table Definition
CREATE TABLE "public"."brand" (
    "id" int8 NOT NULL,
    "title" varchar(255) NOT NULL,
    "slug" varchar(255) NOT NULL CHECK ((slug)::text <> ''::text),
    "h1" varchar(255) DEFAULT NULL::character varying,
    "description" text,
    "seo_title" varchar(255) DEFAULT NULL::character varying,
    "seo_description" text,
    "pos" int4 NOT NULL DEFAULT 0,
    "is_active" bool NOT NULL DEFAULT true,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    "image" varchar(255) DEFAULT NULL::character varying,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."cart";
-- Table Definition
CREATE TABLE "public"."cart" (
    "id" int8 NOT NULL,
    "user_id" int8,
    "guest_token" varchar(64) DEFAULT NULL::character varying,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."page_content";
-- Table Definition
CREATE TABLE "public"."page_content" (
    "id" int8 NOT NULL,
    "page_id" int8 NOT NULL,
    "payload" json NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."delivery";
-- Table Definition
CREATE TABLE "public"."delivery" (
    "id" int8 NOT NULL,
    "name" varchar(255) NOT NULL,
    "address" varchar(255) NOT NULL,
    "is_active" bool NOT NULL DEFAULT true,
    "position" int4 NOT NULL DEFAULT 0,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."customer_order";
-- Table Definition
CREATE TABLE "public"."customer_order" (
    "id" int8 NOT NULL,
    "number" varchar(32) NOT NULL,
    "access_token_hash" varchar(64) NOT NULL,
    "customer_id" int8,
    "status" varchar(32) NOT NULL,
    "comment" text,
    "currency_code" varchar(3) NOT NULL,
    "products_total_minor" int8 NOT NULL,
    "product_discount_minor" int8 NOT NULL,
    "promo_discount_minor" int8 NOT NULL,
    "total_minor" int8 NOT NULL,
    "promo_code" varchar(64) DEFAULT NULL::character varying,
    "promo_title" varchar(255) DEFAULT NULL::character varying,
    "promo_percentage" int2,
    "created_at" timestamp(0) NOT NULL,
    "updated_at" timestamp(0) NOT NULL,
    "customer_first_name" varchar(100) NOT NULL,
    "customer_last_name" varchar(100) NOT NULL,
    "customer_phone" varchar(32) NOT NULL,
    "customer_email" varchar(255) NOT NULL,
    "delivery_id" int8 NOT NULL,
    "pickup_point_name" varchar(255) NOT NULL,
    "pickup_point_address" varchar(255) NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."order_product";
-- Table Definition
CREATE TABLE "public"."order_product" (
    "id" int8 NOT NULL,
    "product_id" int8 NOT NULL,
    "title" varchar(255) NOT NULL,
    "slug" varchar(255) NOT NULL,
    "unit_price_minor" int8 NOT NULL,
    "unit_old_price_minor" int8,
    "currency_code" varchar(3) NOT NULL,
    "quantity" int4 NOT NULL,
    "line_total_minor" int8 NOT NULL,
    "order_id" int8 NOT NULL,
    PRIMARY KEY ("id")
);

INSERT INTO "public"."doctrine_migration_versions" ("version", "executed_at", "execution_time") VALUES
('App\Migrations\Version20261103155159', '2026-11-03 15:56:55', 60),
('App\Migrations\Version20261106195900', '2026-11-06 17:13:11', 66),
('App\Migrations\Version20261108160000', '2026-11-08 16:34:55', 105),
('App\Migrations\Version20261109182656', '2026-11-11 12:17:07', 54),
('App\Migrations\Version20261113170000', '2026-11-13 12:42:03', 108),
('App\Migrations\Version20261116110215', '2026-11-16 11:03:54', 54),
('App\Migrations\Version20261118142839', '2026-11-19 09:44:11', 91),
('App\Migrations\Version20261119103800', '2026-11-20 09:54:08', 110),
('App\Migrations\Version20261119120500', '2026-11-20 09:54:09', 10),
('App\Migrations\Version20261123113800', '2026-11-23 09:34:10', 74),
('App\Migrations\Version20261124113000', '2026-11-24 08:44:23', 46),
('App\Migrations\Version20261126160000', '2026-11-26 16:39:42', 15),
('App\Migrations\Version20261126190000', '2026-11-26 19:08:27', 412),
('App\Migrations\Version20261130132923', '2026-11-30 13:29:47', 167);

INSERT INTO "public"."user" ("id", "name", "surname", "email", "email_verified_at", "password", "role", "status", "phone", "verify_token", "verify_token_expire", "remember_token", "created_at", "updated_at") VALUES
(1, 'admin', 'super', 'admin@hv.de', NULL, '$2y$13$wT.Xv8q64AdmhctO1O2A8OMN/qQDFqibi4xnrOB6VboCmYLZhRzt2', 'admin', 'active', NULL, NULL, NULL, NULL, '2026-11-05 17:58:27', '2026-11-06 19:00:28');

INSERT INTO "public"."messenger_messages" ("id", "body", "headers", "queue_name", "created_at", "available_at", "delivered_at") VALUES
(1, 'O:36:\"Symfony\\Component\\Messenger\\Envelope\":2:{s:44:\"\0Symfony\\Component\\Messenger\\Envelope\0stamps\";a:1:{s:46:\"Symfony\\Component\\Messenger\\Stamp\\BusNameStamp\";a:1:{i:0;O:46:\"Symfony\\Component\\Messenger\\Stamp\\BusNameStamp\":1:{s:55:\"\0Symfony\\Component\\Messenger\\Stamp\\BusNameStamp\0busName\";s:21:\"messenger.bus.default\";}}}s:45:\"\0Symfony\\Component\\Messenger\\Envelope\0message\";O:75:\"App\\Ordering\\Application\\Order\\Notification\\CustomerOrderPlacedNotification\":3:{s:11:\"orderNumber\";s:16:\"HV-261209-A3SN87\";s:14:\"recipientEmail\";s:13:\"tom@gmail.com\";s:17:\"customerFirstName\";s:3:\"Tom\";}}', '[]', 'default', '2026-12-09 12:06:21', '2026-12-09 12:06:21', NULL),
(2, 'O:36:\"Symfony\\Component\\Messenger\\Envelope\":2:{s:44:\"\0Symfony\\Component\\Messenger\\Envelope\0stamps\";a:1:{s:46:\"Symfony\\Component\\Messenger\\Stamp\\BusNameStamp\";a:1:{i:0;O:46:\"Symfony\\Component\\Messenger\\Stamp\\BusNameStamp\":1:{s:55:\"\0Symfony\\Component\\Messenger\\Stamp\\BusNameStamp\0busName\";s:21:\"messenger.bus.default\";}}}s:45:\"\0Symfony\\Component\\Messenger\\Envelope\0message\";O:72:\"App\\Ordering\\Application\\Order\\Notification\\AdminOrderPlacedNotification\":6:{s:11:\"orderNumber\";s:16:\"HV-261209-A3SN87\";s:15:\"recipientEmails\";a:0:{}s:12:\"customerName\";s:9:\"Tom Soyer\";s:13:\"customerEmail\";s:13:\"tom@gmail.com\";s:13:\"customerPhone\";s:12:\"+44235671245\";s:15:\"customerComment\";N;}}', '[]', 'default', '2026-12-09 12:06:21', '2026-12-09 12:06:21', NULL);

INSERT INTO "public"."store_settings" ("id", "section_key", "payload") VALUES
(1, 'contacts', '{"email":"test@gmail.com","email_callback":"","company_info":"HV-store LLC\nFamous e-commerce online store","footer_shop_1":"Torstra\u00dfe 112, 10119 Berlin \n+49 176 4829 1034 \nWork time: 10:00-19:00","footer_shop_2":"Bergmannstra\u00dfe 24, 10961 Berlin\n+49 151 7392 8410 \nWork time: 10:00-19:00","instagram":"https:\/\/instagram.com","facebook":"https:\/\/facebook.com"}'),
(2, 'content', '{"copyright":"2026 \u00a9 HV-store LLC all rights reserved","privacy":"","products_count":"5","brands_count":"10","news_count":"10"}');

INSERT INTO "public"."page" ("id", "title", "slug", "h1", "description", "content", "seo_title", "seo_description", "pos", "is_active", "created_at", "updated_at") VALUES
(1, 'Home', 'home', NULL, NULL, NULL, 'HV-store', 'Super store', 1, 't', '2026-11-08 16:35:46', '2026-11-11 12:23:28'),
(2, 'Catalog', 'catalog', NULL, NULL, NULL, NULL, NULL, 2, 't', '2026-11-08 16:39:30', '2026-11-08 16:39:30'),
(3, 'Cart', 'cart', NULL, NULL, NULL, NULL, NULL, 3, 't', '2026-11-08 16:39:30', '2026-11-08 16:39:30'),
(4, 'Login', 'login', NULL, NULL, NULL, NULL, NULL, 4, 't', '2026-11-08 16:39:30', '2026-11-08 16:39:30'),
(5, 'Register', 'register', NULL, NULL, NULL, NULL, NULL, 5, 't', '2026-11-08 16:39:30', '2026-11-08 16:39:30'),
(6, 'Account', 'account-index', NULL, NULL, NULL, NULL, NULL, 6, 't', '2026-11-08 16:39:30', '2026-11-08 16:39:30'),
(7, 'Contacts', 'contacts', NULL, NULL, NULL, NULL, NULL, 6, 't', '2026-11-08 16:39:30', '2026-11-08 16:39:30');

INSERT INTO "public"."category_characteristic" ("id", "category_id", "characteristic_id", "in_filter", "is_active", "created_at", "updated_at") VALUES
(1, 5, 2, 'f', 't', '2026-11-19 09:57:06', '2026-11-19 09:57:06'),
(2, 6, 2, 'f', 't', '2026-11-19 09:57:40', '2026-11-19 09:57:40'),
(3, 7, 2, 'f', 't', '2026-11-19 09:58:12', '2026-11-19 09:58:12');

INSERT INTO "public"."characteristic" ("id", "title", "measure", "pos", "is_active", "created_at", "updated_at") VALUES
(1, 'Color', NULL, 1, 't', '2026-11-19 09:45:24', '2026-11-19 09:45:24'),
(2, 'Volume', 'ml', 2, 't', '2026-11-19 09:45:40', '2026-11-19 09:45:40'),
(3, 'Weight', 'g', 3, 't', '2026-11-19 09:46:02', '2026-11-19 09:46:02'),
(4, 'Size', 'sm', 4, 't', '2026-11-19 09:46:24', '2026-11-19 09:46:24');

INSERT INTO "public"."category" ("id", "title", "slug", "parent_id", "h1", "level", "description", "content", "seo_title", "seo_description", "pos", "is_active", "created_at", "updated_at") VALUES
(1, 'Perfumery', 'perfumery', NULL, NULL, 1, NULL, NULL, NULL, NULL, 1, 't', '2026-11-16 11:13:01', '2026-11-16 11:13:01'),
(2, 'Makeup', 'makeup', NULL, NULL, 1, NULL, NULL, NULL, NULL, 2, 't', '2026-11-16 11:13:27', '2026-11-16 11:13:27'),
(3, 'Сosmetics', 'cosmetics', NULL, NULL, 1, NULL, NULL, NULL, NULL, 3, 't', '2026-11-16 11:13:59', '2026-11-16 11:13:59'),
(4, 'Accessories', 'accessories', NULL, NULL, 1, NULL, NULL, NULL, NULL, 4, 't', '2026-11-16 11:14:22', '2026-11-16 11:14:22'),
(5, 'Perfume', 'perfume', 1, NULL, 2, NULL, NULL, NULL, NULL, 1, 't', '2026-11-17 08:56:05', '2026-11-19 09:57:06'),
(6, 'Eau de toilette', 'eau-de-toilette', 1, NULL, 2, NULL, NULL, NULL, NULL, 2, 't', '2026-11-17 09:50:36', '2026-11-19 09:57:40'),
(7, 'Eau de parfum', 'eau-de-parfum', 1, NULL, 2, NULL, NULL, NULL, NULL, 3, 't', '2026-11-17 09:52:56', '2026-11-19 09:58:12'),
(8, 'For eyebrows', 'for-eyebrows', 2, NULL, 2, NULL, NULL, NULL, NULL, 1, 't', '2026-11-17 09:53:28', '2026-11-17 09:53:28'),
(9, 'For the eyes', 'for-the-eyes', 2, NULL, 2, NULL, NULL, NULL, NULL, 2, 't', '2026-11-17 09:53:52', '2026-11-17 09:53:52'),
(10, 'For hair', 'for-hair', 3, NULL, 2, NULL, NULL, NULL, NULL, 1, 't', '2026-11-17 09:54:17', '2026-11-17 09:54:17'),
(11, 'For the face', 'for-the-face', 3, NULL, 2, NULL, NULL, NULL, NULL, 2, 't', '2026-11-17 09:54:48', '2026-11-17 09:54:48'),
(12, 'Cosmetic bags', 'cosmetic-bags', 4, NULL, 2, NULL, NULL, NULL, NULL, 1, 't', '2026-11-17 09:55:21', '2026-11-17 09:55:21'),
(13, 'Bijouterie', 'bijouterie', 4, NULL, 2, NULL, NULL, NULL, NULL, 2, 't', '2026-11-17 09:55:54', '2026-11-17 09:55:54');

INSERT INTO "public"."site_menu" ("id", "parent_id", "title", "slug", "has_slug", "pos", "is_active", "created_at", "updated_at") VALUES
(1, NULL, 'Company', 'company', 'f', 1, 't', '2026-11-11 12:24:33', '2026-11-11 12:24:33'),
(2, 1, 'About us', 'about-us', 't', 1, 't', '2026-11-11 12:24:57', '2026-11-11 12:24:57'),
(3, 1, 'News', 'news', 't', 2, 't', '2026-11-11 12:25:24', '2026-11-11 12:25:24'),
(4, 1, 'Privacy Policy', 'privacy-policy', 't', 3, 't', '2026-11-11 12:25:55', '2026-11-11 12:25:55'),
(5, 1, 'Brands', 'brands', 't', 4, 't', '2026-11-11 12:26:12', '2026-11-11 12:26:12'),
(6, NULL, 'Useful', 'useful', 'f', 1, 't', '2026-11-11 12:26:32', '2026-11-11 12:27:12'),
(7, 6, 'Contacts', 'contacts', 't', 1, 't', '2026-11-11 12:27:55', '2026-11-11 12:27:55'),
(8, 6, 'FAQ', 'faq', 't', 2, 't', '2026-11-11 12:28:17', '2026-11-11 12:28:17');

INSERT INTO "public"."cart_item" ("id", "cart_id", "product_id", "quantity") VALUES
(2, 2, 2, 2),
(3, 2, 5, 7),
(5, 4, 2, 2),
(7, 5, 6, 1),
(10, 7, 2, 1);

INSERT INTO "public"."product_characteristic" ("id", "product_id", "characteristic_id", "characteristic_value") VALUES
(1, 1, 2, '100'),
(2, 2, 2, '50'),
(3, 3, 2, '150'),
(4, 4, 2, '200'),
(5, 5, 2, '100'),
(6, 6, 2, '150'),
(7, 7, 2, '200'),
(8, 8, 2, '50'),
(9, 9, 2, '150'),
(10, 10, 2, '100');

INSERT INTO "public"."product" ("id", "category_id", "brand_id", "title", "slug", "h1", "description", "price_minor", "old_price_minor", "currency_code", "balance", "image", "add_images", "seo_title", "seo_description", "pos", "is_active", "created_at", "updated_at", "is_new", "is_hit") VALUES
(1, 6, 1, 'Boss In Motion', 'boss-eau-de-toilette', NULL, 'Famous and luxury spirit', 14000, NULL, 'USD', 6, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-12-09 12:06:21', 't', 't'),
(2, 5, 2, 'Burberry In Motion', 'burberry-eau-de-toilette', NULL, NULL, 12000, 13000, 'USD', 5, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 't', 'f'),
(3, 7, 3, 'Clarins In Motion', 'clarins-eau-de-toilette', NULL, NULL, 11000, NULL, 'USD', 10, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 'f', 'f'),
(4, 5, 4, 'Diesel In Motion', 'diessel-eau-de-toilette', NULL, NULL, 10000, NULL, 'USD', 8, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 'f', 'f'),
(5, 6, 5, 'Gucci In Motion', 'gucci-eau-de-toilette', NULL, NULL, 15000, 16000, 'USD', 10, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 't', 'f'),
(6, 7, 1, 'Boss In Motion', 'boss-eau-de-toilette-1', NULL, NULL, 16000, NULL, 'USD', 9, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 'f', 'f'),
(7, 5, 2, 'Burberry  In Motion', 'burbery-eau-de-toilette-2', NULL, NULL, 17000, NULL, 'USD', 8, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-12-09 12:07:39', 'f', 't'),
(8, 6, 3, 'Clarins In Motion', 'clarins-eau-de-toilette-3', NULL, NULL, 19000, NULL, 'USD', 4, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 'f', 'f'),
(9, 7, 4, 'Diesel In Motion', 'diesel-eau-de-toilette-4', NULL, NULL, 11000, 12000, 'USD', 10, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 'f', 't'),
(10, 5, 5, 'Gucci In Motion', 'gucci-eau-de-toilette-5', NULL, NULL, 12200, NULL, 'USD', 3, 'uploads/products/84840783423eadeee5339d9197206f6a.jpg', NULL, NULL, NULL, 0, 't', '2026-11-20 11:31:20', '2026-11-20 11:32:00', 'f', 'f');

INSERT INTO "public"."brand" ("id", "title", "slug", "h1", "description", "seo_title", "seo_description", "pos", "is_active", "created_at", "updated_at", "image") VALUES
(1, 'Boss', 'boss', NULL, NULL, NULL, NULL, 1, 't', '2026-11-20 10:03:39', '2026-11-24 08:45:04', 'uploads/brands/57ef7abd90c57397ae975c443e95952a.png'),
(2, 'Burberry', 'burberry', NULL, NULL, NULL, NULL, 1, 't', '2026-11-20 10:03:39', '2026-11-20 10:03:39', 'uploads/brands/57ef7abd90c57397ae975c443e95952a.png'),
(3, 'Clarins', 'clarins', NULL, NULL, NULL, NULL, 1, 't', '2026-11-20 10:03:39', '2026-11-20 10:03:39', 'uploads/brands/57ef7abd90c57397ae975c443e95952a.png'),
(4, 'Diesel', 'deisel', NULL, NULL, NULL, NULL, 1, 't', '2026-11-20 10:03:39', '2026-11-20 10:03:39', 'uploads/brands/57ef7abd90c57397ae975c443e95952a.png'),
(5, 'Gucci', 'gucci', NULL, NULL, NULL, NULL, 1, 't', '2026-11-20 10:03:39', '2026-11-20 10:06:13', 'uploads/brands/57ef7abd90c57397ae975c443e95952a.png');

INSERT INTO "public"."cart" ("id", "user_id", "guest_token", "created_at", "updated_at") VALUES
(2, NULL, 'bfb3a922d3185ce8d8ea90fd6ad81d9e2b017944e8e5b6ee56b21ec524c16331', '2026-11-26 16:52:13', '2026-11-26 18:52:11'),
(4, NULL, 'a678e92d7fc4140ab51b76e29aba37ce9f0376049ba16a4c4fcc0ecd7ea452e2', '2026-11-29 14:41:03', '2026-11-29 14:41:03'),
(5, NULL, '34c4ac200e96fa4002f50d8171147bd2af295eef1282d93436a3b6a32866643c', '2026-11-30 12:55:59', '2026-11-30 12:59:39'),
(7, 1, NULL, '2026-12-01 18:25:18', '2026-12-01 18:25:18'),
(8, NULL, '7394fa7ee05200cf76eb651dd7d3daab0d54176695e2718ee5872306221d5f26', '2026-12-09 12:04:58', '2026-12-09 12:06:21');

INSERT INTO "public"."page_content" ("id", "page_id", "payload") VALUES
(1, 1, '{"slides":[{"heading":"New store","description":"Black Friday - 30%","buttonLabel":"To the catalog","buttonUrl":"\/catalog","desktopImage":"uploads\/page-content\/9487c1e98867b7760f235aed04deb7c1.png","mobileImage":"uploads\/page-content\/c262603d54b09e2d90a316575efe7c25.png","isActive":true}],"sections":{"new_arrivals":{"heading":"New arrivals","buttonLabel":"See more","buttonUrl":null},"popular_brands":{"heading":"Popular brands","buttonLabel":"All brands","buttonUrl":null},"price_hits":{"heading":"Price hits","buttonLabel":"See more","buttonUrl":null}}}');

INSERT INTO "public"."delivery" ("id", "name", "address", "is_active", "position", "created_at", "updated_at") VALUES
(1, 'HV Store', 'Torstraße 112,Berlin', 't', 10, '2026-11-30 16:29:47', '2026-11-30 16:29:47'),
(2, 'HV Store', 'Bergmannstra 24,Berlin ', 't', 20, '2026-11-30 16:29:47', '2026-11-30 16:29:47');

INSERT INTO "public"."customer_order" ("id", "number", "access_token_hash", "customer_id", "status", "comment", "currency_code", "products_total_minor", "product_discount_minor", "promo_discount_minor", "total_minor", "promo_code", "promo_title", "promo_percentage", "created_at", "updated_at", "customer_first_name", "customer_last_name", "customer_phone", "customer_email", "delivery_id", "pickup_point_name", "pickup_point_address") VALUES
(2, 'HV-261209-A3SN87', '85e07c5bf434698059bd2ced85410b6c2974189b3d7fece2ef251f5966e660cb', NULL, 'new', NULL, 'USD', 90000, 0, 0, 90000, NULL, NULL, NULL, '2026-12-09 12:06:21', '2026-12-09 12:07:39', 'Tom', 'Soyer', '+44235671245', 'tom@gmail.com', 1, 'HV Store', 'Torstraße 112,Berlin');

INSERT INTO "public"."order_product" ("id", "product_id", "title", "slug", "unit_price_minor", "unit_old_price_minor", "currency_code", "quantity", "line_total_minor", "order_id") VALUES
(3, 7, 'Burberry  In Motion', 'burbery-eau-de-toilette-2', 17000, NULL, 'USD', 2, 34000, 2),
(4, 1, 'Boss In Motion', 'boss-eau-de-toilette', 14000, NULL, 'USD', 4, 56000, 2);



-- Indices
CREATE UNIQUE INDEX uniq_user_email ON public."user" USING btree (email);


-- Indices
CREATE INDEX idx_messenger_messages_queue_name ON public.messenger_messages USING btree (queue_name, available_at, delivered_at, id);


-- Indices
CREATE UNIQUE INDEX uniq_store_settings_section_key ON public.store_settings USING btree (section_key);


-- Indices
CREATE UNIQUE INDEX uniq_page_slug ON public.page USING btree (slug);


-- Indices
CREATE UNIQUE INDEX uniq_category_characteristic ON public.category_characteristic USING btree (category_id, characteristic_id);
CREATE INDEX idx_category_characteristic_characteristic ON public.category_characteristic USING btree (characteristic_id);
ALTER TABLE "public"."category_characteristic" ADD FOREIGN KEY ("category_id") REFERENCES "public"."category"("id") ON DELETE CASCADE;
ALTER TABLE "public"."category_characteristic" ADD FOREIGN KEY ("characteristic_id") REFERENCES "public"."characteristic"("id") ON DELETE CASCADE;


-- Indices
CREATE INDEX idx_64c19c1727aca70 ON public.category USING btree (parent_id);
ALTER TABLE "public"."category" ADD FOREIGN KEY ("parent_id") REFERENCES "public"."category"("id") ON DELETE SET NULL;


-- Indices
CREATE UNIQUE INDEX uniq_site_menu_slug ON public.site_menu USING btree (slug);
CREATE INDEX idx_site_menu_parent ON public.site_menu USING btree (parent_id);
ALTER TABLE "public"."site_menu" ADD FOREIGN KEY ("parent_id") REFERENCES "public"."site_menu"("id") ON DELETE SET NULL;


-- Indices
CREATE INDEX idx_f0fe25271ad5cdbf ON public.cart_item USING btree (cart_id);
CREATE UNIQUE INDEX uniq_cart_item_cart_product ON public.cart_item USING btree (cart_id, product_id);
CREATE INDEX idx_f0fe25274584665a ON public.cart_item USING btree (product_id);
ALTER TABLE "public"."cart_item" ADD FOREIGN KEY ("product_id") REFERENCES "public"."product"("id") ON DELETE CASCADE;
ALTER TABLE "public"."cart_item" ADD FOREIGN KEY ("cart_id") REFERENCES "public"."cart"("id") ON DELETE CASCADE;


-- Indices
CREATE UNIQUE INDEX uniq_product_characteristic ON public.product_characteristic USING btree (product_id, characteristic_id);
CREATE INDEX idx_product_characteristic_characteristic ON public.product_characteristic USING btree (characteristic_id);
CREATE INDEX idx_146d77c4584665a ON public.product_characteristic USING btree (product_id);
ALTER TABLE "public"."product_characteristic" ADD FOREIGN KEY ("characteristic_id") REFERENCES "public"."characteristic"("id") ON DELETE CASCADE;
ALTER TABLE "public"."product_characteristic" ADD FOREIGN KEY ("product_id") REFERENCES "public"."product"("id") ON DELETE CASCADE;


-- Indices
CREATE UNIQUE INDEX uniq_product_slug ON public.product USING btree (slug);
CREATE INDEX idx_product_category ON public.product USING btree (category_id);
CREATE INDEX idx_product_brand ON public.product USING btree (brand_id);
ALTER TABLE "public"."product" ADD FOREIGN KEY ("category_id") REFERENCES "public"."category"("id") ON DELETE RESTRICT;
ALTER TABLE "public"."product" ADD FOREIGN KEY ("brand_id") REFERENCES "public"."brand"("id") ON DELETE RESTRICT;
ALTER TABLE "public"."product" ADD CONSTRAINT "chk_product_old_price_higher" CHECK (((old_price_minor IS NULL) OR (old_price_minor > price_minor)));


-- Indices
CREATE UNIQUE INDEX uniq_brand_slug ON public.brand USING btree (slug);


-- Indices
CREATE UNIQUE INDEX uniq_cart_user ON public.cart USING btree (user_id);
CREATE UNIQUE INDEX uniq_cart_guest_token ON public.cart USING btree (guest_token);
ALTER TABLE "public"."cart" ADD CONSTRAINT "chk_cart_single_owner" CHECK ((((user_id IS NOT NULL) AND (guest_token IS NULL)) OR ((user_id IS NULL) AND (guest_token IS NOT NULL))));


-- Indices
CREATE UNIQUE INDEX uniq_page_content_page_id ON public.page_content USING btree (page_id);
ALTER TABLE "public"."page_content" ADD FOREIGN KEY ("page_id") REFERENCES "public"."page"("id") ON DELETE CASCADE;


-- Indices
CREATE INDEX idx_delivery_active_position ON public.delivery USING btree (is_active, "position");


-- Indices
CREATE INDEX idx_customer_order_status ON public.customer_order USING btree (status);
CREATE INDEX idx_customer_order_created_at ON public.customer_order USING btree (created_at);
CREATE INDEX idx_customer_order_customer ON public.customer_order USING btree (customer_id);
CREATE INDEX idx_customer_order_delivery ON public.customer_order USING btree (delivery_id);
CREATE UNIQUE INDEX uniq_customer_order_number ON public.customer_order USING btree (number);
CREATE UNIQUE INDEX uniq_customer_order_access_token ON public.customer_order USING btree (access_token_hash);


-- Indices
CREATE INDEX idx_order_product_product ON public.order_product USING btree (product_id);
CREATE UNIQUE INDEX uniq_order_product_order_product ON public.order_product USING btree (order_id, product_id);
CREATE INDEX idx_2530ade68d9f6d38 ON public.order_product USING btree (order_id);
ALTER TABLE "public"."order_product" ADD FOREIGN KEY ("order_id") REFERENCES "public"."customer_order"("id") ON DELETE CASCADE;
