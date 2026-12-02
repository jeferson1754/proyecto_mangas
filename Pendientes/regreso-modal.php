<?php
if (isset($_GET['borrar'])) {
   $link = "./?busqueda_manga=&borrar=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['linkeado'])) {
   $link = "./?linkeado=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['sin-fechas'])) {
   $link = "./?sin-fechas=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['sin-actividad'])) {
   $link = "./?sin-actividad=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['mayor-actividad'])) {
   $link = "./?mayor-actividad=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['anime'])) {
   $link = "./?anime=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['tachiyomi'])) {
   $link = "./?tachiyomi=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
} else if (isset($_GET['buscar'])) {
   $parametros_busqueda = [];
   foreach (['busqueda_manga', 'todos', 'capitulos', 'estado', 'dominio'] as $parametro) {
      $valor_parametro = $_GET[$parametro] ?? '';
      if (!is_string($valor_parametro) || strtolower($valor_parametro) === 'array') {
         $valor_parametro = '';
      }
      $parametros_busqueda[$parametro] = $valor_parametro;
   }
   $parametros_busqueda['buscar'] = '';
   $link = "./?" . http_build_query($parametros_busqueda);
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione"; //
   $valor = ""; //
} else if (isset($_GET['tmo'])) {
   $link = "./?tmo=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
}else if (isset($_GET['cantidad-tmo'])) {
   $link = "./?cantidad-tmo=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
}  else {
   $link = "./?borrar=";
   echo '<input type="hidden" name="link" value="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">';
   $lista = "Seleccione";
   $valor = "";
}
