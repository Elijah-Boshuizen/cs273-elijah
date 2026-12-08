# Phase 4 - Schema

🔴 Pokemon Database

A MySQL database design for storing Pokemon information, including stats, types, abilities, egg groups, evolutions and moves.

Author: Elijah Boshuizen
Date: October 2026

📚 Contents
Features
Tables
Relationships
Getting Started
Example Query

✨ Features
Base stats, catch rate, height, weight and training info for each Pokemon
Many-to-many links for types, egg groups, abilities and moves
Evolution tracking with the method for each evolution
CHECK constraints to block invalid values
Foreign keys with cascading updates and deletes

🗂️ Tables
Main Tables
Table	What it stores
Pokemon	Name, Pokedex number, stats and other details
Types	The 18 allowed Pokemon types
Egg_Groups	The allowed egg groups
Abilities	Ability names
Moves	Move type, category, power, accuracy, PP and effect
Linking and Detail Tables
Table	What it does
Evolutions	Stores what a Pokemon evolves into and how
Pokemon_Types	Links Pokemon to types
Pokemon_Egg_Groups	Links Pokemon to egg groups
Pokemon_Abilities	Links Pokemon to abilities
Move_Sets	Links Pokemon to moves

🔗 Relationships
has
has
in
has
in
has
in
learns
in
categorizes
Pokemon
Evolutions
Pokemon_Types
Types
Pokemon_Egg_Groups
Egg_Groups
Pokemon_Abilities
Abilities
Move_Sets
Moves

🚀 Getting Started
Requirements
MySQL 8.0.16 or newer (older versions ignore CHECK constraints)
Setup
Clone this repository.
From the project folder, run the script (replace schema.sql with the actual file name):
bash
mysql -u your_username -p < schema.sql

Warning: The script drops any existing PokemonData database before creating a new one.

🔍 Example Query

List each Pokemon with its types (returns results once data is added):

sql
USE PokemonData;

SELECT p.DexNum, p.PkmnName, t.TypeName
FROM Pokemon p
JOIN Pokemon_Types pt ON p.PkmnID = pt.PkmnID
JOIN Types t ON pt.TypeId = t.TypeId
ORDER BY p.DexNum;
