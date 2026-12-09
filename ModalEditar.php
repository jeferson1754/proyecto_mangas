<?php
// 1. Obtener estados de link disponibles desde $tabla6
$stmt_est = $db->prepare("SELECT $fila8 FROM $tabla6;");
$stmt_est->execute();
$lista_estados_link = $stmt_est->fetchAll(PDO::FETCH_COLUMN);

// 2. Obtener links existentes de este manga antes de renderizar
$id_actual_manga = (int)$mostrar[$fila7];
$q_links_edit = mysqli_query(
  $conexion,
  "SELECT * FROM manga_links WHERE ID_Registro = $id_actual_manga AND Modulo = 'manga' ORDER BY Es_Principal DESC, ID ASC"
);
$links_guardados = $q_links_edit ? mysqli_fetch_all($q_links_edit, MYSQLI_ASSOC) : [];

if (empty($links_guardados)) {
  $links_guardados[] = [
    'Link' => $mostrar[$fila2] ?? '',
    'Estado_Link' => !empty($mostrar[$fila13]) ? $mostrar[$fila13] : 'Activo',
    'Es_Principal' => 1
  ];
}

$indice_principal_guardado = 0;
foreach ($links_guardados as $index => $link_guardado) {
  if ((int)$link_guardado['Es_Principal'] === 1) {
    $indice_principal_guardado = $index;
    break;
  }
}
foreach ($links_guardados as $index => $link_guardado) {
  $links_guardados[$index]['Es_Principal'] = ($index === $indice_principal_guardado) ? 1 : 0;
}
?>

<div class="modal fade" id="edit<?php echo $id_actual_manga; ?>" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content border-0 shadow-lg rounded-lg">
      <div class="modal-header bg-gradient-to-r from-purple-600 to-indigo-600 text-white">
        <h5 class="modal-title d-flex align-items-center fw-bold">
          <i class="fas fa-edit me-2"></i>Actualizar Manga
        </h5>
        <button type="button" class="btn-close btn-close-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <form method="POST" action="recib_Update.php" id="mi-formulario-<?php echo $id_actual_manga; ?>" class="form-editar-manga">
        <input type="hidden" name="id" value="<?php echo $id_actual_manga; ?>">
        <input type="hidden" name="cantidad" value="<?php echo $mostrar[$titulo3]; ?>">
        <?php include('regreso-modal.php'); ?>

        <div class="modal-body p-4">
          <!-- Nombre del Manga -->
          <div class="mb-4">
            <label class="form-label fw-bold"><?php echo $fila1 ?></label>
            <div class="input-group">
              <textarea name="fila1" id="inputarea<?php echo $id_actual_manga; ?>"
                class="form-control border-end-0 rounded-start" required
                oninput="replicarTextoDesdeTextarea('<?php echo $id_actual_manga; ?>')"><?php echo htmlspecialchars($mostrar[$fila1]); ?></textarea>
              <button class="btn btn-light border" type="button" onclick="mostrarDiv('<?php echo $id_actual_manga; ?>')">
                <i class="fa-solid fa-arrows-rotate me-1"></i>Cambiar
              </button>
            </div>

            <div id="formDiv<?php echo $id_actual_manga; ?>" class="mt-3 bg-light p-3 rounded-3 shadow-sm" style="display: none;">
              <label class="form-label">Buscar sugerencias:</label>
              <input type="text" list="suggestions<?php echo $id_actual_manga; ?>"
                id="inputText<?php echo $id_actual_manga; ?>"
                name="inputText<?php echo $id_actual_manga; ?>"
                class="form-control"
                value="<?php echo htmlspecialchars($mostrar[$fila1]); ?>"
                oninput="replicarTextoDesdeInput('<?php echo $id_actual_manga; ?>')">
              <datalist id="suggestions<?php echo $id_actual_manga; ?>">
                <?php
                $query_list = "SELECT * FROM `nombres_mangas` WHERE ID_Manga = $id_actual_manga";
                $result_list = mysqli_query($conexion, $query_list);
                while ($row_list = mysqli_fetch_assoc($result_list)) {
                  echo "<option value='" . htmlspecialchars($row_list['Nombre'], ENT_QUOTES) . "'>";
                }
                ?>
              </datalist>
            </div>
          </div>

          <!-- Info Grid -->
          <div class="row g-3">
            <!-- Gestión Dinámica de Múltiples Links -->
            <div class="col-12">
              <div class="bg-light p-3 rounded border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <label class="form-label fw-bold mb-0">
                    <i class="fas fa-link me-1 text-primary"></i> <?php echo $fila2; ?> y <?php echo $titulo1; ?>
                  </label>
                  <button type="button" class="btn btn-sm btn-outline-primary" onclick="agregarFilaLink('<?php echo $id_actual_manga; ?>')">
                    <i class="fas fa-plus me-1"></i> Agregar otra web
                  </button>
                </div>

                <div id="contenedor-links-<?php echo $id_actual_manga; ?>" class="contenedor-links">
                  <?php foreach ($links_guardados as $index => $item_link): ?>
                    <div class="row g-2 align-items-center mb-2 fila-link-item">
                      <!-- Selector de Link Principal -->
                      <div class="col-auto" title="Marcar como link principal">
                        <div class="form-check">
                          <input class="form-check-input radio-principal" type="radio"
                            form="mi-formulario-<?php echo $id_actual_manga; ?>"
                            name="link_principal_<?php echo $id_actual_manga; ?>"
                            value="<?php echo $index; ?>"
                            onchange="seleccionarLinkPrincipal(this, '<?php echo $id_actual_manga; ?>')"
                            <?php echo ($item_link['Es_Principal'] == 1) ? 'checked' : ''; ?>>
                        </div>
                      </div>

                      <!-- URL -->
                      <div class="col-md-6">
                        <input type="text"
                          form="mi-formulario-<?php echo $id_actual_manga; ?>"
                          name="links[]"
                          class="form-control form-control-sm input-link-url"
                          placeholder="https://..."
                          value="<?php echo htmlspecialchars($item_link['Link'], ENT_QUOTES); ?>">
                      </div>

                      <!-- Estado del Link -->
                      <div class="col-md-4">
                        <select form="mi-formulario-<?php echo $id_actual_manga; ?>"
                          name="estados_link[]"
                          class="form-select form-select-sm">
                          <?php foreach ($lista_estados_link as $est_opcion): ?>
                            <option value="<?php echo htmlspecialchars($est_opcion, ENT_QUOTES); ?>"
                              <?php echo ($est_opcion === $item_link['Estado_Link']) ? 'selected' : ''; ?>>
                              <?php echo htmlspecialchars($est_opcion); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>

                      <!-- Botón Eliminar Fila -->
                      <div class="col-auto">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarFilaLink(this, '<?php echo $id_actual_manga; ?>')" title="Quitar enlace">
                          <i class="fas fa-trash"></i>
                        </button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <small class="text-muted"><i class="fas fa-info-circle"></i> El círculo azul indica cuál web se abrirá al hacer clic en el título del manga.</small>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila3 ?></label>
                <input type="number"
                  name="fila3"
                  class="form-control"
                  step="any"
                  value="<?php echo (float)$mostrar[$fila3]; ?>"
                  placeholder="Ej: 191.5">
                <small class="text-muted">Capítulo actual leído</small>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila4 ?></label>
                <input type="number"
                  name="fila4"
                  class="form-control"
                  step="any"
                  value="<?php echo (float)$mostrar[$fila4]; ?>"
                  placeholder="Ej: 191.5">
                <small class="text-muted">Total publicado</small>
              </div>
            </div>

            <div class="col-12 mt-3">
              <div class="form-group bg-light p-2 rounded border">
                <label class="form-label fw-bold text-primary">
                  <i class="fas fa-puzzle-piece me-1"></i> ¿Hubo capítulos decimales intermedios?
                </label>
                <input type="text"
                  name="decimales_extra"
                  class="form-control form-control-sm"
                  inputmode="decimal"
                  placeholder="Ejemplo: 431.5, 432.2">
                <small class="text-muted">Anota los capítulos intermedios separados por comas. Deben ser mayores al capítulo actual y menores al total nuevo.</small>
              </div>
            </div>

            <!-- Estado -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila8 ?></label>
                <select name="fila8" class="form-select" required>
                  <?php
                  $stmt = $db->prepare("SELECT * FROM $tabla3;");
                  $stmt->execute();
                  $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);

                  if (empty($mostrar[$fila8])) {
                    echo "<option value=''>Selecciona un estado</option>";
                  }

                  if ($estados) {
                    foreach ($estados as $estado_opcion) {
                      echo "<option value='{$estado_opcion['Estado']}' " .
                        ($estado_opcion['Estado'] === $mostrar[$fila8] ? 'selected' : '') .
                        ">{$estado_opcion['Estado']}</option>";
                    }
                  }
                  ?>
                </select>
              </div>
            </div>

            <!-- Lista -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila6 ?></label>
                <select name="fila6" class="form-select" required>
                  <?php
                  $stmt = $db->prepare("SELECT * FROM $tabla2;");
                  $stmt->execute();
                  $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);

                  if (empty($mostrar[$fila6])) {
                    echo "<option value=''>Selecciona una Lista</option>";
                  }

                  if ($estados) {
                    foreach ($estados as $lista_opcion) {
                      echo "<option value='{$lista_opcion[$fila1]}' " .
                        ($lista_opcion[$fila1] === $mostrar[$fila6] ? 'selected' : '') .
                        ">{$lista_opcion[$fila1]}</option>";
                    }
                  }
                  ?>
                </select>
              </div>
            </div>
          </div>

          <!-- Fechas Frame -->
          <div class="mt-4">
            <iframe id="iframeFechas-<?php echo $id_actual_manga; ?>"
              src="fechas.php?variable=<?php echo urlencode($id_actual_manga); ?>"
              class="w-100 rounded"
              style="height: 200px;"
              frameborder="0">
            </iframe>

            <div id="error-<?php echo $id_actual_manga; ?>"
              class="alert alert-danger align-items-center mt-2"
              style="display: none;">
              <i class="fa-solid fa-triangle-exclamation me-2"></i>
              <span id="error-mensaje-<?php echo $id_actual_manga; ?>"></span>
            </div>

            <input type="hidden" name="fila10" id="fechaActual-<?php echo $id_actual_manga; ?>" value="<?php echo htmlspecialchars($mostrar[$fila10], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="fila11" id="fechaDestino-<?php echo $id_actual_manga; ?>" value="<?php echo htmlspecialchars($mostrar[$fila11], ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <!-- Anime Switch -->
          <div class="form-check form-switch mt-4" style="margin-left: 120px;">
            <input class="form-check-input anime-toggle-switch" type="checkbox" name="Anime" value="SI"
              id="animeCheck-<?php echo $id_actual_manga; ?>"
              data-target-div="animeSearchDiv-<?php echo $id_actual_manga; ?>"
              style="transform: scale(1.5);"
              <?php echo ($mostrar['Anime'] == "SI") ? "checked" : ""; ?>>
            <label class="form-check-label ms-2" for="animeCheck-<?php echo $id_actual_manga; ?>">¿Tiene Anime?</label>
          </div>

          <!-- Buscador Anime -->
          <div class="col-12 mt-3" id="animeSearchDiv-<?php echo $id_actual_manga; ?>" style="display: <?php echo ($mostrar['Anime'] == "SI") ? 'block' : 'none'; ?>;">
            <label for="animeInput-<?php echo $id_actual_manga; ?>">Buscar Anime:</label>
            <?php
            $id_anime = intval($mostrar['ID_Anime']);
            if (!empty($id_anime)) {
              echo "<input type='text' name='animeid' id='animeInput-{$id_actual_manga}' value='{$mostrar['ID_Anime']}' class='form-control'>";
            } else {
              echo "<input class='form-control' list='animeList-{$id_actual_manga}' id='animeInput-{$id_actual_manga}' name='animeInput' placeholder='Escribe el nombre del anime...'>";
              $query_list = "SELECT `Nombre` FROM `anime` ORDER BY `Nombre` ASC";
              $result_list = mysqli_query($conexion, $query_list);

              if ($result_list) {
                echo "<datalist id='animeList-{$id_actual_manga}'>";
                while ($row_list = mysqli_fetch_assoc($result_list)) {
                  echo "<option value='" . htmlspecialchars($row_list['Nombre'], ENT_QUOTES, 'UTF-8') . "'>";
                }
                echo "</datalist>";
              } else {
                echo "<datalist id='animeList-{$id_actual_manga}'><option value='No hay anime disponible'></datalist>";
              }
            }
            ?>
          </div>

          <div class="modal-footer border-top mt-4">
            <button type="button" class="btn btn-light" data-dismiss="modal" data-bs-dismiss="modal">
              <i class="fas fa-times me-2"></i>Cerrar
            </button>
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save me-2"></i>Guardar Cambios
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if (!defined('ASSETS_MODAL_EDITAR_CARGADOS')): define('ASSETS_MODAL_EDITAR_CARGADOS', true); ?>
  <style>
    .modal-content {
      border: none;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: #6366f1;
      box-shadow: 0 0 0 0.25rem rgba(99, 102, 241, 0.25);
    }

    .form-check-input:checked {
      background-color: #6366f1;
      border-color: #6366f1;
    }

    .alert-danger {
      border-left: 4px solid #dc3545;
    }

    .bg-gradient-to-r {
      background: linear-gradient(to right, #7c3aed, #4f46e5);
    }
  </style>

  <script>
    function replicarTextoDesdeTextarea(id) {
      const texto = document.getElementById(`inputarea${id}`).value;
      document.getElementById(`inputText${id}`).value = texto;
    }

    function replicarTextoDesdeInput(id) {
      const texto = document.getElementById(`inputText${id}`).value;
      document.getElementById(`inputarea${id}`).value = texto;
    }

    function mostrarDiv(id) {
      const div = document.getElementById(`formDiv${id}`);
      div.style.display = div.style.display === 'none' ? 'block' : 'none';
    }

    function agregarFilaLink(idManga) {
      const contenedor = document.getElementById('contenedor-links-' + idManga);
      const filas = contenedor.querySelectorAll('.fila-link-item');
      const nuevaFila = filas[0].cloneNode(true);

      // Usamos la clase .input-link-url en lugar de input[type="url"]
      nuevaFila.querySelector('.input-link-url').value = '';
      
      const radio = nuevaFila.querySelector('.radio-principal');
      radio.checked = false;

      contenedor.appendChild(nuevaFila);

      // Reindexar todos los radios para mantener sincronía con PHP
      contenedor.querySelectorAll('.radio-principal').forEach(function(r, idx) {
        r.value = idx;
      });
    }

    function seleccionarLinkPrincipal(radio, idManga) {
      const contenedor = document.getElementById('contenedor-links-' + idManga);
      contenedor.querySelectorAll('.radio-principal').forEach(function(otroRadio) {
        otroRadio.checked = (otroRadio === radio);
      });
    }

    function eliminarFilaLink(boton, idManga) {
      const contenedor = document.getElementById('contenedor-links-' + idManga);
      const filas = contenedor.querySelectorAll('.fila-link-item');

      if (filas.length <= 1) {
        filas[0].querySelector('.input-link-url').value = '';
        return;
      }

      const filaActual = boton.closest('.fila-link-item');
      const eraPrincipal = filaActual.querySelector('.radio-principal').checked;
      filaActual.remove();

      const filasRestantes = contenedor.querySelectorAll('.fila-link-item');
      filasRestantes.forEach((fila, idx) => {
        fila.querySelector('.radio-principal').value = idx;
      });

      if (eraPrincipal && filasRestantes.length > 0) {
        filasRestantes[0].querySelector('.radio-principal').checked = true;
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      // Validación de fechas en todos los formularios de edición
      document.querySelectorAll('.form-editar-manga').forEach(function(form) {
        const id = form.id.replace('mi-formulario-', '');
        const iframe = document.getElementById('iframeFechas-' + id);
        if (iframe) {
          iframe.addEventListener('load', function() {
            const iframeDocument = iframe.contentDocument || iframe.contentWindow.document;
            const fechaInput1 = iframeDocument.querySelector('[id^="date1-"]');
            const fechaInput2 = iframeDocument.querySelector('[id^="date2-"]');
            if (fechaInput1 && fechaInput2) {
              document.getElementById('fechaActual-' + id).value = fechaInput1.value;
              document.getElementById('fechaDestino-' + id).value = fechaInput2.value;
            }
          });
        }

        form.addEventListener('submit', function(event) {
          const id = this.id.replace('mi-formulario-', '');
          const iframe = document.getElementById('iframeFechas-' + id);
          if (!iframe) return;

          const iframeDocument = iframe.contentDocument || iframe.contentWindow.document;
          const fechaInput1 = iframeDocument.querySelector('[id^="date1-"]');
          const fechaInput2 = iframeDocument.querySelector('[id^="date2-"]');

          const error = document.getElementById('error-' + id);
          const errorMensaje = document.getElementById('error-mensaje-' + id);

          if (fechaInput1 && fechaInput2) {
            if (!fechaInput1.value || !fechaInput2.value) {
              errorMensaje.textContent = 'Las fechas deben estar completas.';
              error.style.display = 'flex';
              event.preventDefault();
              return;
            }

            if (fechaInput1.value === fechaInput2.value) {
              errorMensaje.textContent = 'Las fechas no pueden ser iguales.';
              error.style.display = 'flex';
              event.preventDefault();
              return;
            } else if (fechaInput1.value < fechaInput2.value) {
              errorMensaje.textContent = 'La Ultima Fecha no puede ser menor a la Penultima Fecha.';
              error.style.display = 'flex';
              event.preventDefault();
              return;
            }

            error.style.display = 'none';
            document.getElementById('fechaActual-' + id).value = fechaInput1.value;
            document.getElementById('fechaDestino-' + id).value = fechaInput2.value;
          } else {
            errorMensaje.textContent = 'No se pudieron cargar las fechas. Intenta nuevamente.';
            error.style.display = 'flex';
            event.preventDefault();
          }
        });
      });

      // Switch de Anime
      document.querySelectorAll('.anime-toggle-switch').forEach(function(chk) {
        chk.addEventListener('change', function() {
          const targetDiv = document.getElementById(this.dataset.targetDiv);
          if (targetDiv) {
            targetDiv.style.display = this.checked ? 'block' : 'none';
          }
        });
      });
    });
  </script>
<?php endif; ?>