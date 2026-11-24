<?php

?>
<hr>
                <h2>Foto de perfil</h2>
                <p class="card-description">
                    Elige una imagen JPG, PNG, GIF o WEBP de hasta 2 MB.
                </p>
                <form action="processes/profile_image.proc.php"
                    method="POST"
                    enctype="multipart/form-data">
                    <div class="form-field">
                        <label for="profile-image">Seleccionar imagen</label>
                        <input
                            type="file"
                            id="profile-image"
                            name="profile_image"
                            accept="image/jpeg,image/png,image/gif,image/webp"
                            required>
                    </div>
                    <button type="submit">Guardar foto</button>
                </form>