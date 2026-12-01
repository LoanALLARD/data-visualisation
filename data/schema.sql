-- RobinIA : schéma de la base SQLite
-- Un usage = une image reprise par un site, à une date donnée.

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS usages;
DROP TABLE IF EXISTS images;
DROP TABLE IF EXISTS sites;
DROP TABLE IF EXISTS auteurs;

CREATE TABLE auteurs (
  id        INTEGER PRIMARY KEY,
  nom       TEXT NOT NULL,
  metier    TEXT NOT NULL,
  ville     TEXT NOT NULL,
  verifie   INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE images (
  id        INTEGER PRIMARY KEY,
  auteur_id INTEGER NOT NULL REFERENCES auteurs(id),
  titre     TEXT NOT NULL,
  lieu      TEXT NOT NULL,
  licence   TEXT NOT NULL,
  cree_le   TEXT NOT NULL,          -- AAAA-MM-JJ
  url_image TEXT,                   -- lien vers l'image (vide pour les données d'exemple)
  ref       TEXT NOT NULL UNIQUE    -- numéro de fiche, ex. RB-2025-0412-0087
);

CREATE TABLE sites (
  id        INTEGER PRIMARY KEY,
  nom       TEXT NOT NULL,
  domaine   TEXT NOT NULL,
  type      TEXT NOT NULL CHECK (type IN ('presse', 'reseaux', 'blogs', 'ecommerce', 'ia')),
  pays      TEXT NOT NULL           -- code ISO à 2 lettres, ou INT pour international
);

CREATE TABLE usages (
  id         INTEGER PRIMARY KEY,
  image_id   INTEGER NOT NULL REFERENCES images(id),
  site_id    INTEGER NOT NULL REFERENCES sites(id),
  vu_le      TEXT NOT NULL,         -- date de première apparition, AAAA-MM-JJ
  commercial INTEGER NOT NULL DEFAULT 0,
  statut     TEXT NOT NULL CHECK (statut IN ('a_traiter', 'a_verifier', 'autorise', 'pas_mon_image', 'resolu')),
  UNIQUE (image_id, site_id)
);

CREATE INDEX idx_usages_image ON usages(image_id);
CREATE INDEX idx_usages_site  ON usages(site_id);
CREATE INDEX idx_usages_date  ON usages(vu_le);
CREATE INDEX idx_images_auteur ON images(auteur_id);
