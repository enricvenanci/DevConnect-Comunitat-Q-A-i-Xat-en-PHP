# DevConnect - fòrum de preguntes i respostes

Fòrum en PHP amb PDO i MySQL, connectat a l'esquema `db_dev_content` de
`sql/bd.sql` (`tbl_usuarios`, `tbl_preguntas`, `tbl_respuestas` i les taules
relacionades). Permet registrar-se i iniciar sessió, publicar preguntes, editar
o eliminar les pròpies i respondre preguntes. Les preguntes i respostes mostren
l'autor i la data; les respostes s'ordenen de més recent a més antiga.

## Posada en marxa

1. Importa `sql/bd.sql` a MySQL (per exemple, des de phpMyAdmin).
2. Revisa les credencials i el nom de la base de dades a `bd/conexion.php`.
3. Obre `DAW2_DevConnect/index.php` des del servidor PHP local.

No es necessita JavaScript per als fluxos implementats. Les accions de creació,
edició, eliminació i resposta requereixen una sessió iniciada. Les dades es
consulten amb sentències preparades PDO; les contrasenyes s'emmagatzemen amb
BCRYPT. L'esquema no defineix eliminacions en cascada, per això l'eliminació
d'una pregunta es fa dins d'una transacció i neteja primer els registres
relacionats de respostes, likes i adjunts.