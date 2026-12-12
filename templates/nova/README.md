# Nova theme

Nova is an optional theme. To try it, open user preferences and select **Nova**
for the desired device layout, then save. Select another theme to switch back.

After installing this code into a Spotweb instance, run
`php bin/upgrade-db.php` from that instance's root. The security upgrade adds
the permission for authenticated users to select Nova.

The theme helper is included in Composer's generated classmap. After installing
or updating this directory manually, regenerate the autoloader from the
Spotweb root:

```sh
composer dump-autoload
```
