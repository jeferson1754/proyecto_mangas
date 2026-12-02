<div class="modal fade" id="edit<?php echo $mostrar[$fila7]; ?>" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content border-0 shadow-lg rounded-lg">
      <div class="modal-header bg-gradient-to-r from-purple-600 to-indigo-600 text-white">
        <h5 class="modal-title d-flex align-items-center fw-bold">
          <i class="fas fa-edit me-2"></i>Actualizar Manga
        </h5>
        <button type="button" class="btn-close btn-close-white" data-dismiss="modal" aria-label="Close"></button>
      </div>

      <form method="POST" action="recib_Update.php" id="mi-formulario-<?php echo $mostrar[$fila7]; ?>">
        <input type="hidden" name="id" value="<?php echo $mostrar[$fila7]; ?>">
        <input type="hidden" name="cantidad" value="<?php echo $mostrar[$titulo3]; ?>">
        <input type="hidden" name="link_principal" id="link-principal-<?php echo $mostrar[$fila7]; ?>"
          value="<?php echo $indice_principal_guardado ?? 0; ?>">
        <?php include('regreso-modal.php'); ?>

        <div class="modal-body p-4">
          <!-- Nombre del Manga -->
          <div class="mb-4">
            <label class="form-label fw-bold"><?php echo $fila1 ?></label>
            <div class="input-group">
              <textarea name="fila1" id="inputarea<?php echo $mostrar[$fila7]; ?>"
                class="form-control border-end-0 rounded-start" required
                oninput="replicarTextoDesdeTextarea('<?php echo $mostrar[$fila7]; ?>')"><?php echo htmlspecialchars($mostrar[$fila1]); ?></textarea>
              <button class="btn btn-light border" type="button" onclick="mostrarDiv('<?php echo $mostrar[$fila7]; ?>')">
                <i class="fa-solid fa-arrows-rotate me-1"></i>Cambiar
              </button>
            </div>

            <div id="formDiv<?php echo $mostrar[$fila7]; ?>" class="mt-3 bg-light p-3 rounded-3 shadow-sm" style="display: none;">
              <label class="form-label">Buscar sugerencias:</label>
              <input type="text" list="suggestions<?php echo $mostrar[$fila7]; ?>"
                id="inputText<?php echo $mostrar[$fila7]; ?>"
                name="inputText<?php echo $mostrar[$fila7]; ?>"
                class="form-control"
                value="<?php echo htmlspecialchars($mostrar[$fila1]); ?>"
                oninput="replicarTextoDesdeInput('<?php echo $mostrar[$fila7]; ?>')">
              <datalist id="suggestions<?php echo $mostrar[$fila7]; ?>">
                <?php
                $query_list = "SELECT * FROM `nombres_pendientes` WHERE ID_Pendientes='$mostrar[$fila7]'";
                $result_list = mysqli_query($conexion, $query_list);
                while ($row_list = mysqli_fetch_assoc($result_list)) {
                  echo "<option value='" . htmlspecialchars($row_list['Nombre']) . "'>";
                }
                ?>
              </datalist>
            </div>
          </div>

          <!-- Info Grid -->
          <div class="row g-3">
            <div class="col-12">
              <div class="bg-light p-3 rounded border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <label class="form-label fw-bold mb-0">
                    <i class="fas fa-link me-1 text-primary"></i> <?php echo $fila2; ?> y <?php echo $titulo1; ?>
                  </label>
                  <button type="button" class="btn btn-sm btn-outline-primary" onclick="agregarFilaLink('<?php echo $mostrar[$fila7]; ?>')">
                    <i class="fas fa-plus me-1"></i> Agregar otra web
                  </button>
                </div>

                <?php
                $stmt_est = $db->prepare("SELECT $fila8 FROM $tabla6;");
                $stmt_est->execute();
                $lista_estados_link = $stmt_est->fetchAll(PDO::FETCH_COLUMN);

                $id_pendiente = (int)$mostrar[$fila7];
                $q_links_edit = mysqli_query(
                  $conexion,
                  "SELECT * FROM manga_links WHERE ID_Registro = $id_pendiente AND Modulo = 'pendiente' ORDER BY Es_Principal DESC, ID ASC"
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

                <div id="contenedor-links-<?php echo $id_pendiente; ?>" class="contenedor-links">
                  <?php foreach ($links_guardados as $index => $item_link): ?>
                    <div class="row g-2 align-items-center mb-2 fila-link-item">
                      <div class="col-auto" title="Marcar como link principal">
                        <div class="form-check">
                          <input class="form-check-input radio-principal" type="radio"
                            name="link_principal_<?php echo $id_pendiente; ?>"
                            value="<?php echo $index; ?>"
                            onchange="seleccionarLinkPrincipal(this, '<?php echo $id_pendiente; ?>')"
                            <?php echo ((int)$item_link['Es_Principal'] === 1) ? 'checked' : ''; ?>>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <input type="url" name="links[]" class="form-control form-control-sm"
                          placeholder="https://..."
                          value="<?php echo htmlspecialchars($item_link['Link'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                      </div>
                      <div class="col-md-4">
                        <select name="estados_link[]" class="form-select form-select-sm">
                          <?php foreach ($lista_estados_link as $est_opcion): ?>
                            <option value="<?php echo htmlspecialchars($est_opcion, ENT_QUOTES, 'UTF-8'); ?>"
                              <?php echo ($est_opcion === $item_link['Estado_Link']) ? 'selected' : ''; ?>>
                              <?php echo htmlspecialchars($est_opcion, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="col-auto">
                        <button type="button" class="btn btn-sm btn-outline-danger"
                          onclick="eliminarFilaLink(this, '<?php echo $id_pendiente; ?>')" title="Quitar enlace">
                          <i class="fas fa-trash"></i>
                        </button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <small class="text-muted"><i class="fas fa-info-circle"></i> El círculo azul indica qué web se abrirá al hacer clic en el título.</small>
              </div>
            </div>

            <!-- Capítulos -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila3 ?></label>
                <input type="number" name="fila3" class="form-control" step="any" value="<?php echo $mostrar[$fila3]; ?>">
              </div>
            </div>

            <!-- Total -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila4 ?></label>
                <input type="number" name="fila4" class="form-control" step="any" value="<?php echo $mostrar[$fila4]; ?>">
              </div>
            </div>

            <div class="col-12">
              <label class="form-label fw-bold">Capítulos decimales intermedios</label>
              <input type="text" name="decimales_extra" class="form-control" inputmode="decimal" placeholder="Ejemplo: 431.5, 432.2">
              <small class="text-muted">Separados por comas; deben estar entre el total actual y el nuevo total.</small>
            </div>

            <!-- Estado -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label fw-bold"><?php echo $fila8 ?></label>
                <select name="fila8" class="form-select" required>
                  <?php
                  $query = "SELECT * FROM $tabla3;";
                  $stmt = $db->prepare($query);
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
                  $query = "SELECT * FROM $tabla2;";
                  $stmt = $db->prepare($query);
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
            <iframe id="iframeFechas-<?php echo $mostrar[$fila7]; ?>"
              src="fechas.php?variable=<?php echo urlencode($mostrar[$fila7]); ?>"
              class="w-100 rounded"
              style="height: 200px;"
              frameborder="0">
            </iframe>

            <div id="error-<?php echo $mostrar[$fila7]; ?>"
              class="alert alert-danger align-items-center mt-2"
              style="display: none;">
              <i class="fa-solid fa-triangle-exclamation me-2"></i>
              <span id="error-mensaje-<?php echo $mostrar[$fila7]; ?>"></span>
            </div>

            <input type="hidden" name="fila10" id="fechaActual-<?php echo $mostrar[$fila7]; ?>">
            <input type="hidden" name="fila11" id="fechaDestino-<?php echo $mostrar[$fila7]; ?>">
          </div>

          <!-- Anime Switch -->
          <div class="form-check form-switch mt-4" style="margin-left: 120px;">
            <input class="form-check-input" type="checkbox" name="Anime" value="SI" id="animeCheck-<?php echo $mostrar[$fila7]; ?>" style="transform: scale(1.5);"
              <?php echo ($mostrar['Anime'] == "SI") ? "checked" : ""; ?>>
            <label class="form-check-label ms-2" for="animeCheck-<?php echo $mostrar[$fila7]; ?>">¿Tiene Anime?</label>
          </div>

          <!-- Este div se mostrará solo si el checkbox está marcado -->
          <div class="col-12 mt-3" id="animeSearchDiv-<?php echo $mostrar[$fila7]; ?>" style="display: <?php echo ($mostrar['Anime'] == "SI") ? 'block' : 'none'; ?>;">
            <label for="animeList-<?php echo $mostrar[$fila7]; ?>">Buscar Anime:</label>

            <?php
            // Escapa el valor de ID_Anime para evitar SQL Injection
            $id_anime = intval($mostrar['ID_Anime']);

            if (!empty($id_anime)) {
              // Si el ID_Anime no está vacío, se muestra el valor directamente
              echo "<input type='text' name='animeid' id='animeInput-{$mostrar[$fila7]}' value='{$mostrar['ID_Anime']}' class='form-control'>";
            } else {
              // Si no hay un ID_Anime, mostramos un input con datalist para buscar
              echo "<input class='form-control' list='animeList-{$mostrar[$fila7]}' id='animeInput-{$mostrar[$fila7]}' name='animeInput' placeholder='Escribe el nombre del anime...'>";

              // Consulta para obtener los nombres de anime
              $query_list = "SELECT `Nombre` FROM `anime` ORDER BY `Nombre` ASC";
              $result_list = mysqli_query($conexion, $query_list);

              if ($result_list) {
                echo "<datalist id='animeList-{$mostrar[$fila7]}'>";
                while ($row_list = mysqli_fetch_assoc($result_list)) {
                  // Usamos htmlspecialchars para prevenir inyecciones XSS
                  echo "<option value='" . htmlspecialchars($row_list['Nombre'], ENT_QUOTES, 'UTF-8') . "'>";
                }
                echo "</datalist>";
              } else {
                // Si no hay resultados, mostrar una opción por defecto
                echo "<datalist id='animeList-{$mostrar[$fila7]}'>
                  <option value='No hay anime disponible'>
                </datalist>";
              }
            }
            ?>
          </div>
        </div>

        <div class="modal-footer border-top">
          <button type="button" class="btn btn-light" data-dismiss="modal">
            <i class="fas fa-times me-2"></i>Cerrar
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save me-2"></i>Guardar Cambios
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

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
  document.getElementById('mi-formulario-<?php echo $mostrar[$fila7]; ?>').addEventListener('submit', function(event) {
    var iframe = document.getElementById('iframeFechas-<?php echo $mostrar[$fila7]; ?>');
    var iframeDocument = iframe.contentDocument || iframe.contentWindow.document;

    // Obtener todos los elementos input en el iframe que contienen fechas
    var fechaInput1 = iframeDocument.querySelector('[id^="date1-"]');
    var fechaInput2 = iframeDocument.querySelector('[id^="date2-"]');


    var error = document.getElementById('error-<?php echo $mostrar[$fila7]; ?>');
    var errorMensaje = document.getElementById('error-mensaje-<?php echo $mostrar[$fila7]; ?>');

    // Verificar si las fechas son iguales
    if (fechaInput1.value === fechaInput2.value) {
      errorMensaje.textContent = 'Las fechas no pueden ser iguales.'; // Mensaje de error
      error.style.display = 'flex'; // Mostrar el mensaje de error
      event.preventDefault(); // Evitar el envío del formulario
      return;
    } else if (fechaInput1.value < fechaInput2.value) {
      errorMensaje.textContent = 'La Ultima Fecha no puede ser menor a la Penultima Fecha.'; // Mensaje de error
      error.style.display = 'flex'; // Mostrar el mensaje de error
      event.preventDefault(); // Evitar el envío del formulario
      return;
    }

    // Ocultar el mensaje de error si estaba visible
    error.style.display = 'none';

    // Pasar los valores a los inputs ocultos del formulario
    document.getElementById('fechaActual-<?php echo $mostrar[$fila7]; ?>').value = fechaInput1.value;
    document.getElementById('fechaDestino-<?php echo $mostrar[$fila7]; ?>').value = fechaInput2.value;

  });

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

  function agregarFilaLink(idPendiente) {
    const contenedor = document.getElementById('contenedor-links-' + idPendiente);
    const filas = contenedor.querySelectorAll('.fila-link-item');
    const nuevaFila = filas[0].cloneNode(true);
    nuevaFila.querySelector('input[type="url"]').value = '';
    const radio = nuevaFila.querySelector('.radio-principal');
    radio.value = filas.length;
    radio.checked = false;
    contenedor.appendChild(nuevaFila);
    contenedor.querySelectorAll('.radio-principal').forEach(function(otroRadio, idx) {
      otroRadio.value = idx;
    });
  }

  function seleccionarLinkPrincipal(radio, idPendiente) {
    const contenedor = document.getElementById('contenedor-links-' + idPendiente);
    contenedor.querySelectorAll('.radio-principal').forEach(function(otroRadio) {
      otroRadio.checked = otroRadio === radio;
    });
    document.getElementById('link-principal-' + idPendiente).value = radio.value;
  }

  function eliminarFilaLink(boton, idPendiente) {
    const contenedor = document.getElementById('contenedor-links-' + idPendiente);
    const filas = contenedor.querySelectorAll('.fila-link-item');

    if (filas.length <= 1) {
      filas[0].querySelector('input[type="url"]').value = '';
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
    const forms = document.querySelectorAll('[id^="mi-formulario-"]');
    forms.forEach(form => {
      form.addEventListener('submit', function(e) {
        const id = this.id.replace('mi-formulario-', '');
        if (!validarFormulario(id)) {
          e.preventDefault();
        }
      });
    });
  });
</script>
<script>
  // Usamos el ID único para cada elemento
  const checkbox = document.getElementById('animeCheck-<?php echo $mostrar[$fila7]; ?>');
  const animeDiv = document.getElementById('animeSearchDiv-<?php echo $mostrar[$fila7]; ?>');

  // Asegurarse de que el div esté visible si el checkbox está marcado al cargar la página
  if (checkbox.checked) {
    animeDiv.style.display = 'block';
  } else {
    animeDiv.style.display = 'none';
  }

  // Escuchar el cambio en el checkbox para mostrar/ocultar el div
  checkbox.addEventListener('change', function() {
    animeDiv.style.display = this.checked ? 'block' : 'none';
  });
</script>