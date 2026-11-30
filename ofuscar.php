<?php
/**
 * Script para Ofuscar el Código Fuente (Anti-Robo)
 * Copia todo el proyecto actual hacia una nueva carpeta "Ingreso_tecnico_Seguro"
 * y ofusca los archivos PHP clave para proteger la propiedad intelectual.
 */
set_time_limit(0);

$source = __DIR__;
$destination = dirname(__DIR__) . '/Ingreso_tecnico_Seguro';

// Carpetas que NO deberíamos ofuscar ni copiar innecesariamente pesadas (o copiar tal cual)
$exclude_obfuscation = ['tcpdf', 'fpdf', 'PHPMailer-master', 'uploads', '.git', '.gemini'];
$exclude_copy = ['.git', '.gemini', 'instalar_tcpdf.php', 'ofuscar.php', 'Ingreso_tecnico_Seguro'];

echo "<h2>Generador de Producción Segura</h2>";

if (!is_dir($destination)) {
    mkdir($destination, 0755, true);
}

function rrmdir($dir)
{
    if (is_dir($dir)) {
        $objects = scandir($dir);
        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                if (is_dir($dir . DIRECTORY_SEPARATOR . $object) && !is_link($dir . "/" . $object))
                    rrmdir($dir . DIRECTORY_SEPARATOR . $object);
                else
                    unlink($dir . DIRECTORY_SEPARATOR . $object);
            }
        }
        rmdir($dir);
    }
}

// Limpiamos destino
rrmdir($destination);
mkdir($destination, 0755, true);

function custom_copy_raw($src, $dst, $exclude_cpy)
{
    if (in_array(basename($src), $exclude_cpy))
        return;

    if (is_dir($src)) {
        if (!is_dir($dst))
            mkdir($dst, 0755, true);
        $files = scandir($src);
        foreach ($files as $file) {
            if ($file != "." && $file != "..") {
                custom_copy_raw($src . DIRECTORY_SEPARATOR . $file, $dst . DIRECTORY_SEPARATOR . $file, $exclude_cpy);
            }
        }
    } else if (file_exists($src)) {
        copy($src, $dst);
    }
}

function custom_copy_and_obfuscate($src, $dst, $exclude_obf, $exclude_cpy)
{
    if (in_array(basename($src), $exclude_cpy))
        return;

    if (in_array(basename($src), $exclude_obf) && is_dir($src)) {
        // Es una carpeta de librería (ej. tcpdf), la pasamos cruda sin ofuscar su interior
        custom_copy_raw($src, $dst, $exclude_cpy);
        return;
    }

    if (is_dir($src)) {
        if (!is_dir($dst))
            mkdir($dst, 0755, true);

        $files = scandir($src);
        foreach ($files as $file) {
            if ($file != "." && $file != "..") {
                custom_copy_and_obfuscate($src . DIRECTORY_SEPARATOR . $file, $dst . DIRECTORY_SEPARATOR . $file, $exclude_obf, $exclude_cpy);
            }
        }
    } else if (file_exists($src)) {
        $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if ($ext === 'php') {
            // OFUSCAR PHP
            $content = file_get_contents($src);
            $clean_content = preg_replace('/^\s*<\?php\s*/i', '', $content);
            $clean_content = preg_replace('/\?>\s*$/i', '', $clean_content);

            // Base64 + Gzdeflate simple
            $encoded = base64_encode(gzdeflate("?>\n" . $content));
            $obfuscated = "<?php\n/* Lucmatek Secure System */\neval(gzinflate(base64_decode('$encoded')));\n?>";

            file_put_contents($dst, $obfuscated);
        } else {
            copy($src, $dst);
        }
    }
}

echo "<p>Ofuscando y construyendo carpeta segura en: <strong>" . htmlspecialchars($destination) . "</strong></p>";
custom_copy_and_obfuscate($source, $destination, $exclude_obfuscation, $exclude_copy);
echo "<p style='color:green;'><strong>¡Sistema Asegurado y Ofuscado!</strong> Los archivos fuente originales permanecen intactos aquí. Debe subir al servidor de CPanel únicamente los contenidos de la nueva carpeta <code>Ingreso_tecnico_Seguro</code>.</p>";
?>