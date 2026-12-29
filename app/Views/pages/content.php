
<div class="aj-static-page-wrapper">

    <div class="container">

        <div class="aj-static-page">

            <div class="aj-static-page-heading">

                <div class="aj-static-page-breadcrumb">
                    <a href="<?= site_url('/') ?>">Home</a>
                    <i class="bi bi-chevron-right"></i>
                    <span><?= esc($section) ?></span>
                </div>

                <h1><?= esc($title) ?></h1>

                <p><?= esc($subtitle) ?></p>

            </div>

            <div class="aj-static-page-content">

                <?= $content ?>

            </div>

            <div class="aj-static-page-footer">

                <strong>
                    <?= esc($brandName) ?>
                </strong>

                <p>
                    Operated by <?= esc($companyName) ?>.
                </p>

                <p>
                    Questions?
                    <a href="mailto:stoxbiniyog@gmail.com">
                        Contact our team
                    </a>
                </p>

            </div>

        </div>

    </div>

</div>
