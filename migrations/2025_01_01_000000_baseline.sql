-- Baseline migration marker.
-- The initial schema is created by database/schema.sql during installation.
-- This file exists so the migrations ledger has a known starting point; the
-- update system will only run NEW migration files added after this one.
-- (No-op statement below keeps the file valid for the runner.)
SELECT 1;
