# Phase 7 — PHP App

Pokedex Web App

A simple PHP and MySQL app for adding and viewing Pokemon.

What You Can Do
Add a Pokemon with its stats, types, egg groups and abilities
Search abilities while picking up to 3
View Fire-type Pokemon in a table of base stats
Files
text
.
├── db.php       # Database connection
├── insert.php   # Add a new Pokemon
└── read.php     # View the list
Quick Start

You need PHP (with pdo_mysql) and MySQL.

Create the PokemonData database using your schema script.
Add data to the Types, Egg_Groups and Abilities tables.
Enter your own MySQL login in db.php.
Run this in the project folder:
bash
php -S localhost:8000
Visit http://localhost:8000/read.php.
How It Works
insert.php checks the form input.
If something is wrong, it shows error messages and keeps what you typed.
If everything is valid, it saves the Pokemon and its links in one transaction.
You are then sent to read.php with a success message.
Security
Prepared statements keep user input separate from SQL.
htmlspecialchars() escapes text shown on the page.
Never upload your real database password.
Author

Elijah Boshuizen, CS273
