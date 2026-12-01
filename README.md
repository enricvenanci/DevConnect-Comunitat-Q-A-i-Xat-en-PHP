# DevConnect - fòrum de preguntes i respostes

Fòrum en PHP amb PDO i MySQL, connectat a la base de dades `db_dev_content`.
Permet registrar-se, iniciar sessió, publicar preguntes, editar o eliminar les
pròpies, respondre i conversar amb amistats.

## Posada en marxa

1. Importa `sql/Dev_content_db.sql` a MySQL (per exemple, des de phpMyAdmin).
2. Revisa les credencials i el nom de la base de dades a `bd/conexion.php`.
3. Obre l'arrel del projecte al servidor local. A l'estructura actual:
   `http://localhost/0613clase/DevConnect-Comunitat-Q-A-i-Xat-en-PHP/`

Les accions que modifiquen dades requereixen una sessió iniciada. La validació
del servidor és l'autoritat; JavaScript afegeix validació als formularis
d'accés i registre i actualitza els "M'agrada" sense recarregar la pàgina.
Sense JavaScript, els "M'agrada" continuen funcionant amb el formulari normal.