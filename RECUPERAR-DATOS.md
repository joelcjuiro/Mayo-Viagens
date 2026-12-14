# Si algún texto, dato o configuración tuyo se perdió al aplicar la actualización

Esta actualización ya **no reemplaza** `lang/*/header.php`, `lang/*/site.php`, `lang/*/resenas.php`, `config/mayo.php` ni `config/legal.php`
(lo nuevo va en archivos nuevos). Pero las versiones anteriores del zip sí los traían. Si perdiste algo, git lo tiene:

```bash
git status                                   # qué archivos cambiaron
git diff -- lang config                      # revisa QUÉ cambió (las líneas con "-" son lo que había antes)
git checkout -- lang/es/site.php lang/pt/site.php lang/en/site.php
git checkout -- lang/es/header.php lang/pt/header.php lang/en/header.php
git checkout -- lang/es/resenas.php lang/pt/resenas.php lang/en/resenas.php
git checkout -- config/mayo.php config/legal.php
```
(`git checkout -- archivo` devuelve el archivo a tu último commit, con TUS textos. Los archivos nuevos del blog, cookies, tours y Google
son independientes y no se tocan.) Si ya subiste y publicaste, usa `git log -- lang/es/site.php` y `git checkout <commit-anterior> -- lang/es/site.php`.

Imágenes: si `php artisan mayo:imagenes --aplicar` cambió o movió alguna, **los originales están intactos** en `storage/app/imagenes-originales/<fecha>/`.
