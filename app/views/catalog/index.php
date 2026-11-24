<?php
// Ikon yang tidak ada di Feather (gedung dan tempat tidur), digambar langsung sebagai SVG.
$svgIcon = static function (string $name): string {
  $paths = [
    'building' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
    'bed' => '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M12 4v6"/><path d="M2 18h20"/>',
  ];
  return '<svg class="feather" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
};
?>
<div class="catalog-page">
  <section class="catalog-hero">
    <div class="catalog-hero-text">
      <p class="catalog-eyebrow">Hunian yang terasa seperti rumah</p>
      <h1>Temukan kost yang pas untukmu.</h1>
      <p class="catalog-sub">Jelajahi hunian pilihan di kota-kota favoritmu.</p>
    </div>
    <div class="catalog-stats">
      <div class="catalog-stat">
        <span class="catalog-stat-icon"><?= $svgIcon('building') ?></span>
        <div><small>Gedung</small><strong><?= e($stats['gedung']) ?></strong></div>
      </div>
      <div class="catalog-stat">
        <span class="catalog-stat-icon"><i data-feather="map-pin"></i></span>
        <div><small>Kota</small><strong><?= e($stats['kota']) ?></strong></div>
      </div>
      <div class="catalog-stat">
        <span class="catalog-stat-icon"><?= $svgIcon('bed') ?></span>
        <div><small>Unit tersedia</small><strong><?= e($stats['unit']) ?></strong></div>
      </div>
    </div>
  </section>

  <form class="filter-bar" method="get" action="<?= e(url('/')) ?>">
    <?php if ($selectedProvince !== null): ?>
      <input type="hidden" name="province_id" value="<?= e($selectedProvince) ?>">
    <?php endif; ?>

    <div class="filter-field filter-field--search">
      <label for="q">Cari kota atau kost</label>
      <div class="field-wrap">
        <i data-feather="search"></i>
        <input type="search" id="q" name="q" maxlength="100" placeholder="Contoh: Bandung" value="<?= e($q ?? '') ?>">
      </div>
    </div>

    <div class="filter-field">
      <label for="city_id">Kota / wilayah</label>
      <div class="select-wrap">
        <i data-feather="map-pin"></i>
        <select id="city_id" name="city_id" data-searchable>
          <option value="">Semua wilayah</option>
          <?php foreach ($cityOptions as $city): ?>
            <option value="<?= e($city['id']) ?>" <?= $selectedCity === (int) $city['id'] ? 'selected' : '' ?>>
              <?= e($city['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="filter-field">
      <label for="room_class">Kelas kamar</label>
      <div class="select-wrap">
        <?= $svgIcon('bed') ?>
        <select id="room_class" name="room_class">
          <option value="">Semua kelas</option>
          <?php foreach ($classOptions as $class): ?>
            <option value="<?= e($class['name']) ?>" <?= $selectedClass === $class['name'] ? 'selected' : '' ?>>
              <?= e($class['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="filter-field">
      <label for="kost_type">Jenis kost</label>
      <div class="select-wrap">
        <i data-feather="users"></i>
        <select id="kost_type" name="kost_type">
          <option value="">Semua jenis</option>
          <?php foreach (kost_types() as $code => $label): ?>
            <option value="<?= e($code) ?>" <?= $selectedKostType === $code ? 'selected' : '' ?>>
              <?= e($label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="filter-actions">
      <button type="submit" class="btn-apply"><i data-feather="sliders"></i> Terapkan</button>
      <a class="btn-reset" href="<?= e(url('/')) ?>"><i data-feather="rotate-ccw"></i> Reset</a>
    </div>
  </form>

  <?php if ($hasFilter): ?>
    <p class="result-count"><?= e($resultCount) ?> <?= $showCities ? 'kota' : 'hunian' ?> ditemukan</p>
  <?php endif; ?>

  <?php if (!empty($provinces)): ?>
    <section class="region-section" aria-labelledby="region-title">
      <div class="section-head">
        <div>
          <h2 id="region-title">Jelajahi berdasarkan wilayah</h2>
          <p>Pilih area untuk menemukan kost di sekitarmu</p>
        </div>
      </div>

      <nav class="province-row" aria-label="Pilih provinsi">
        <?php foreach ($provinces as $province): ?>
          <?php $isActive = $selectedProvince === (int) $province['id']; ?>
          <a class="province-item <?= $isActive ? 'active' : '' ?>"
            href="<?= e(url('/?province_id=' . (int) $province['id'])) ?>"
            <?= $isActive ? 'aria-current="true"' : '' ?>>
            <span class="province-circle">
              <?php if ($province['photo_url'] !== null): ?>
                <img src="<?= e($province['photo_url']) ?>" alt="Foto <?= e($province['name']) ?>">
              <?php else: ?>
                <?= e(mb_strtoupper(mb_substr($province['name'], 0, 2))) ?>
              <?php endif; ?>
            </span>
            <span class="province-name"><?= e($province['name']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <?php if ($selectedProvince !== null && $selectedProvinceName !== null): ?>
        <p class="province-filter-info">
          Menampilkan <?= $showCities ? 'kota' : 'hunian' ?> di <strong><?= e($selectedProvinceName) ?></strong>
          · <a href="<?= e(url('/')) ?>">Tampilkan semua</a>
        </p>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if ($showCities): ?>
    <section class="catalog-section">
      <div class="section-head">
        <div>
          <h2><?= $selectedProvinceName !== null ? 'Kota di ' . e($selectedProvinceName) : 'Semua kota' ?></h2>
          <p>Pilih kota untuk melihat gedung yang tersedia</p>
        </div>
      </div>
      <div class="city-grid">
        <?php foreach ($cities as $city): ?>
          <a class="city-card" href="<?= e(url('/?city_id=' . (int) $city['id'])) ?>">
            <div class="city-card-media">
              <?php if ($city['photo_url'] !== null): ?>
                <!-- Gambar di-crop otomatis agar rasio foto tetap proporsional. -->
                <img src="<?= e($city['photo_url']) ?>" alt="Foto <?= e($city['name']) ?>">
              <?php else: ?>
                <span><?= e($city['name']) ?></span>
              <?php endif; ?>
            </div>
            <div class="city-card-content">
              <h2><?= e($city['name']) ?></h2>
              <?php if ($city['description'] !== null && trim((string) $city['description']) !== ''): ?>
                <p class="city-description"><?= e($city['description']) ?></p><!-- Deskripsi ditampilkan lengkap tanpa dipotong CSS. -->
              <?php endif; ?>
              <!-- tampilan harga mulai dari di kartu -->
              <?php
              $minPrice = $city['min_monthly_price'];
              $maxPrice = $city['max_monthly_price'];
              ?>
              <?php if ($minPrice !== null): ?>
                <p class="city-price">
                  <?php if ((float) $minPrice === (float) $maxPrice): ?>
                    Bulanan <strong>Rp <?= e(number_format((float) $minPrice, 0, ',', '.')) ?></strong>
                  <?php else: ?>
                    Bulanan mulai dari
                    <strong>
                      <span class="price-min">Rp <?= e(number_format((float) $minPrice, 0, ',', '.')) ?></span>
                      <span class="price-max">– Rp <?= e(number_format((float) $maxPrice, 0, ',', '.')) ?></span>
                    </strong>
                  <?php endif; ?>
                </p>
              <?php endif; ?>

              <p class="city-stats">
                <span><?= e($city['property_count']) ?> gedung</span>
                <span aria-hidden="true">·</span>
                <span class="<?= (int) $city['available_units'] > 0 ? 'available' : '' ?>"><?= e($city['available_units']) ?> unit tersedia</span>
                <span class="arrow" aria-hidden="true">→</span>
              </p>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php else: ?>
    <section class="catalog-section property-list">
      <div class="section-head">
        <div>
          <?php if ($isFeatured): ?>
            <h2>Kost pilihan untukmu</h2>
          <?php elseif ($selectedCity !== null && $selectedCityName !== null): ?>
            <h2><?= e($selectedCityName) ?></h2>
          <?php else: ?>
            <h2>Hasil pencarian</h2>
          <?php endif; ?>
        </div>

        <form class="sort-form" method="get" action="<?= e(url('/')) ?>">
          <?php foreach (['q' => $q, 'city_id' => $selectedCity, 'room_class' => $selectedClass, 'kost_type' => $selectedKostType, 'province_id' => $selectedProvince] as $name => $value): ?>
            <?php if ($value !== null && $value !== ''): ?>
              <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
            <?php endif; ?>
          <?php endforeach; ?>
          <label for="sort">Urutkan</label>
          <select id="sort" name="sort" onchange="this.form.submit()">
            <option value="relevansi" <?= $sort === 'relevansi' ? 'selected' : '' ?>>Relevansi</option>
            <option value="termurah" <?= $sort === 'termurah' ? 'selected' : '' ?>>Harga termurah</option>
            <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama A–Z</option>
          </select>
        </form>
      </div>

      <?php if (!$properties): ?>
        <div class="card">
          <p>Tidak ada gedung yang cocok dengan filter tersebut. Coba ubah kata kunci atau tekan Reset.</p>
        </div>
      <?php else: ?>
        <div class="property-grid">
          <?php foreach ($properties as $property): ?>
            <article class="card property-card">
              <div class="property-card-media">
                <?php if ($property['photo_url'] !== null): ?>
                  <img src="<?= e($property['photo_url']) ?>" alt="Foto <?= e($property['name']) ?>">
                <?php else: ?>
                  <span aria-hidden="true">🏢</span>
                <?php endif; ?>
              </div>
              <div class="split">
                <div>
                  <p class="eyebrow"><?= e($property['city_name']) ?></p>
                  <h3><?= e($property['name']) ?></h3>
                  <p><?= e($property['address']) ?></p>
                  <span class="kost-type kost-type-<?= e($property['kost_type']) ?>"><?= e(kost_type_label($property['kost_type'])) ?></span>
                </div>
                <span class="badge <?= (int) $property['accepts_online'] ? 'available' : 'unavailable' ?>">
                  <?= (int) $property['accepts_online'] ? 'Menerima booking online' : 'Belum menerima pemesanan online' ?>
                </span>
              </div>
              <p><strong><?= e($property['available_units']) ?> unit tersedia</strong></p>
              <div class="property-classes">
                <?php foreach ($classesByProperty[(int) $property['id']] ?? [] as $class): ?>
                  <section class="class-summary">
                    <h4><?= e($class['name']) ?></h4>
                    <?php $priceShown = false; ?>
                    <?php foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $type => $label): ?>
                      <?php $price = $class[$type . '_price']; ?>
                      <?php if (!$priceShown && $price !== null): ?>
                        <p><?= e($label) ?>: <strong>Rp <?= e(number_format((float) $price, 0, ',', '.')) ?></strong></p>
                        <?php $priceShown = true; ?>
                      <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (!$priceShown): ?><p>Harga belum tersedia.</p><?php endif; ?>
                  </section>
                <?php endforeach; ?>
              </div>
              <a class="button" href="<?= e(url('/katalog/gedung/' . (int) $property['id'])) ?>">Lihat kamar dan pesan</a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
