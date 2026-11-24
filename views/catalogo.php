<?php
$search = trim(is_string($_GET['q'] ?? null) ? mb_substr($_GET['q'], 0, 120) : '');
$category = max(0, (int)($_GET['categoria'] ?? 0));
$number = max(1, (int)($_GET['pagina'] ?? 1)); $size = 9;
$categories = query("SELECT *, id_categoria AS id FROM categorias WHERE estado='ACTIVO' ORDER BY nombre")->fetchAll();
$where = "s.estado='ACTIVO' AND u.estado='ACTIVO' AND u.aprobacion='APROBADA' AND c.estado='ACTIVO'"; $params = [];
if ($search !== '') {
    $where .= ' AND (s.titulo LIKE ? OR s.descripcion LIKE ? OR CONCAT(u.nombre,\' \',u.apellido) LIKE ?)';
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($category) { $where .= ' AND s.id_categoria=?'; $params[] = $category; }
$total = (int)query("SELECT COUNT(*) FROM servicios s JOIN usuario_profesional u ON u.id_usuario_profesional=s.id_usuario_profesional JOIN categorias c ON c.id_categoria=s.id_categoria WHERE $where", $params)->fetchColumn();
$last = max(1, (int)ceil($total/$size)); $number = min($last, $number); $offset = ($number-1)*$size;
$services = query("SELECT s.*, s.id_servicio AS id, c.nombre AS categoria, u.nombre, u.apellido, u.id_usuario_profesional AS usuario_id, u.foto_perfil, 'PROFESIONAL' AS rol,
 (SELECT AVG(r.calificacion) FROM resenas r JOIN solicitudes so ON so.id_solicitud=r.id_solicitud JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad WHERE d.id_servicio=s.id_servicio) AS rating,
 (SELECT COUNT(*) FROM disponibilidad d WHERE d.id_servicio=s.id_servicio AND d.estado='ACTIVO' AND d.cupos_disponibles>0 AND TIMESTAMP(d.fecha,d.hora_inicio)>NOW()) AS horarios
 FROM servicios s JOIN usuario_profesional u ON u.id_usuario_profesional=s.id_usuario_profesional JOIN categorias c ON c.id_categoria=s.id_categoria WHERE $where ORDER BY s.id_servicio LIMIT $size OFFSET $offset", $params)->fetchAll();
?>
<section class="hero">
    <div><span class="eyebrow">Talento independiente, conexiones directas</span><h1>El talento correcto.<br><em>Sin complicaciones.</em></h1></div>
    <div class="hero-copy"><p>Encuentra a alguien que sepa hacerlo. Explora servicios, elige un horario y conecta con tu próximo profesional.</p><a class="text-link" href="#explorar">Encuentra tu servicio <?= icon('arrow') ?></a></div>
</section>
<section id="explorar" class="catalog-section">
    <form class="search-panel" method="get" action="index.php">
        <input type="hidden" name="page" value="catalogo">
        <div class="search-input"><label for="q">Servicio o profesional</label><input id="q" name="q" maxlength="120" placeholder="Soporte, traducción, consultoría…" value="<?= e($search) ?>"></div>
        <div><label for="categoria">Categoría</label><select id="categoria" name="categoria"><option value="0">Todas las categorías</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $category === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach ?></select></div>
        <button>Buscar <?= icon('arrow') ?></button>
    </form>
    <div class="category-chips"><a class="chip <?= !$category ? 'selected' : '' ?>" href="<?= e(url('catalogo', ['q'=>$search])) ?>#explorar">Todos</a><?php foreach ($categories as $c): ?><a class="chip <?= $category === (int)$c['id'] ? 'selected' : '' ?>" href="<?= e(url('catalogo', ['categoria'=>$c['id'],'q'=>$search])) ?>#explorar"><?= e($c['nombre']) ?></a><?php endforeach ?></div>
    <div class="section-heading"><h2>Servicios disponibles</h2><span class="muted"><?= $total ?> resultado<?= $total === 1 ? '' : 's' ?></span></div>
    <div class="service-grid">
    <?php foreach ($services as $s): ?>
        <article class="service-card">
            <div class="service-art"><span class="service-icon"><?= icon($s['icono']) ?></span><span class="art-category"><?= e($s['categoria']) ?></span></div>
            <div class="service-body">
                <div class="provider-line"><?= avatar_markup(['id'=>$s['usuario_id'],'rol'=>'PROFESIONAL','nombre'=>$s['nombre'],'apellido'=>$s['apellido'],'foto_perfil'=>$s['foto_perfil']]) ?><span><?= e($s['nombre'] . ' ' . $s['apellido']) ?></span><span class="rating"><?= $s['rating'] ? '★ ' . number_format((float)$s['rating'], 1) : 'Sin reseñas' ?></span></div>
                <h3><a href="<?= e(url('detalle', ['id'=>$s['id']])) ?>"><?= e($s['titulo']) ?></a></h3>
                <p><?= e(mb_strimwidth($s['descripcion'], 0, 142, '…')) ?></p>
                <div class="service-bottom"><div><strong><?= money($s['precio']) ?></strong><small>por atención</small></div><a class="round-link" href="<?= e(url('detalle', ['id'=>$s['id']])) ?>" aria-label="Ver <?= e($s['titulo']) ?>"><?= icon('arrow') ?></a></div>
                <div class="availability <?= $s['horarios'] ? '' : 'muted' ?>"><span class="dot"></span><?= $s['horarios'] ? 'Horarios disponibles' : 'Sin horarios por ahora' ?></div>
            </div>
        </article>
    <?php endforeach ?>
    </div>
    <?php if (!$services): ?>
        <div class="empty panel">
            <?= icon('briefcase', 'heading-icon') ?>
            <h3><?= $search !== '' || $category ? 'No encontramos servicios' : 'Todavía no hay servicios publicados' ?></h3>
            <p><?= $search !== '' || $category ? 'Prueba otra búsqueda o categoría.' : 'Explora los ejemplos de abajo o publica tu primera oferta.' ?></p>
            <?php if ($search !== '' || $category): ?><a href="<?= e(url()) ?>">Limpiar filtros →</a><?php endif ?>
        </div>
    <?php endif ?>
    <?php if ($last > 1): ?><nav class="pagination" aria-label="Paginación"><?php if ($number > 1): ?><a class="button secondary" href="<?= e(url('catalogo', ['q'=>$search,'categoria'=>$category,'pagina'=>$number-1])) ?>#explorar">← Anterior</a><?php endif ?><span>Página <?= $number ?> de <?= $last ?></span><?php if ($number < $last): ?><a class="button secondary" href="<?= e(url('catalogo', ['q'=>$search,'categoria'=>$category,'pagina'=>$number+1])) ?>#explorar">Siguiente →</a><?php endif ?></nav><?php endif ?>
</section>
<?php require ROOT . '/views/demo-services.php'; ?>
<section class="join-banner"><div><h2>¿Qué sabes hacer?</h2><p>Haz espacio para tu talento. Publica un servicio y empieza a conectar.</p></div><a class="button secondary" href="<?= e(url(user() && in_array(user()['rol'], ['ADMIN','PROFESIONAL']) ? 'servicios' : 'registro')) ?>">Ofrecer mis servicios <?= icon('plus') ?></a></section>
