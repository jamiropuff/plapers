<?php
/**
 * Editar usuario: /panel/usuarios/editar/{id_usuario} (UserController::editar_usuario).
 */
$idUsuario = (int) $usuario['id_user'];
$errores = session()->getFlashdata('errores') ?? [];
$exito = session()->getFlashdata('success');
$valor = static fn (string $campo) => esc((string) ($usuario[$campo] ?? ''));
?>
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <?php if ($exito): ?>
                <div class="alert alert-success"><?= esc($exito) ?></div>
            <?php endif; ?>
            <?php if ($errores): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ((array) $errores as $error): ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-dark d-flex justify-content-between align-items-center">
                    <h4 class="mb-0 text-white">Usuario #<?= $idUsuario ?></h4>
                    <a href="<?= esc($volverUrl) ?>" class="btn btn-sm btn-light">
                        <i class="fa-solid fa-arrow-left me-1"></i> Regresar a usuarios
                    </a>
                </div>

                <form method="post" action="<?= base_url('panel/usuarios/editar/' . $idUsuario) ?>" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <h5 class="mb-3">Datos personales</h5>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="nombres" class="form-label">Nombre(s) *</label>
                                <input type="text" id="nombres" name="nombres" class="form-control" maxlength="200" required value="<?= $valor('nombres') ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="paterno" class="form-label">Apellido paterno</label>
                                <input type="text" id="paterno" name="paterno" class="form-control" maxlength="100" value="<?= $valor('paterno') ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="materno" class="form-label">Apellido materno</label>
                                <input type="text" id="materno" name="materno" class="form-control" maxlength="100" value="<?= $valor('materno') ?>">
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="mb-3">Cuenta</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="correo_electronico" class="form-label">Correo electrónico *</label>
                                <input type="email" id="correo_electronico" name="correo_electronico" class="form-control" maxlength="150" required value="<?= $valor('correo_electronico') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="username" class="form-label">Nombre de usuario</label>
                                <input type="text" id="username" name="username" class="form-control" maxlength="100" value="<?= $valor('username') ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="id_rol" class="form-label">Rol *</label>
                                <select id="id_rol" name="id_rol" class="form-select" <?= $esPropio ? 'disabled' : '' ?>>
                                    <?php foreach ($roles as $rol): ?>
                                        <option value="<?= (int) $rol['id_rol'] ?>" <?= (int) $rol['id_rol'] === (int) $usuario['id_rol'] ? 'selected' : '' ?>><?= esc($rol['nom_rol']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($esPropio): ?>
                                    <input type="hidden" name="id_rol" value="<?= (int) $usuario['id_rol'] ?>">
                                    <small class="text-muted">No puedes cambiar el rol de tu propia cuenta.</small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label for="id_tipo_usuario" class="form-label">Tipo de usuario (precios) *</label>
                                <select id="id_tipo_usuario" name="id_tipo_usuario" class="form-select">
                                    <?php foreach ($tipos as $tipo): ?>
                                        <option value="<?= (int) $tipo['id_tipo_usuario'] ?>" <?= (int) $tipo['id_tipo_usuario'] === (int) $usuario['id_tipo_usuario'] ? 'selected' : '' ?>><?= esc(ucfirst($tipo['tipo_usuario'])) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label d-block">Estatus</label>
                                <div class="form-check form-switch mt-2">
                                    <input type="hidden" name="active" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="active" name="active" value="1"
                                        <?= (int) $usuario['active'] === 1 ? 'checked' : '' ?> <?= $esPropio ? 'disabled' : '' ?>>
                                    <label class="form-check-label" for="active">Usuario activo (puede iniciar sesión)</label>
                                </div>
                                <?php if ($esPropio): ?>
                                    <input type="hidden" name="active" value="1">
                                    <small class="text-muted">No puedes desactivar tu propia cuenta.</small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="mb-1">Cambiar contraseña</h5>
                        <p class="text-muted small mb-3">Déjalo en blanco para conservar la contraseña actual.</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Nueva contraseña</label>
                                <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirm" class="form-label">Confirmar nueva contraseña</label>
                                <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" autocomplete="new-password">
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="<?= esc($volverUrl) ?>" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
