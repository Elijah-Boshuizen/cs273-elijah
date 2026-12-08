# Phase 6 — Seed Data

Pokemon Seed Data

seed.sql fills the PokemonData database with data for Pokemon #1 to #151.

What's Included
Table	Rows
Pokemon	151
Types	18
Egg_Groups	15
Abilities	114
Moves	204
Evolutions	72
Pokemon_Types	217
Pokemon_Egg_Groups	191
Pokemon_Abilities	395
Move_Sets	1,093
How to Load It
Run your schema script first to create the database and tables.
Run the seed file (this assumes both files are in your current folder):
bash
mysql -u your_username -p < seed.sql
Check That It Worked
sql
USE PokemonData;
SELECT COUNT(*) FROM Pokemon;    -- expected: 151
SELECT COUNT(*) FROM Move_Sets;  -- expected: 1093
Important Notes
Load into a fresh database. The linking tables use fixed ID numbers, which assume auto-increment starts at 1.
Run the file once. Running it again will cause duplicate errors.
