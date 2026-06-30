<?php
require_once __DIR__ . '/../includes/auth.php';
$pageTitle = 'About';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:14px;">The Platform</p>
    <h1>About <em>Essence d&rsquo;Or</em></h1>
    <p style="color:var(--text-mid); font-size:0.88rem; margin-top:14px; max-width:560px;">
      A curated Customer-to-Customer marketplace connecting South African buyers and sellers of authentic perfumes and fine jewellery.
    </p>
  </div>
</div>

<section class="section">
  <div class="container">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:80px; align-items:start;">
      <div>
        <p class="eyebrow" style="margin-bottom:16px;">Mission</p>
        <h2 style="margin-bottom:24px;">Luxury Resale <em><i>Done Right</i></em></h2>
        <p style="color:var(--text-mid); margin-bottom:18px;">
          Essence d&rsquo;Or was founded to address a clear gap in the South African market: a dedicated, trustworthy space for the peer-to-peer exchange of authentic fragrances and jewellery.
        </p>
        <p style="color:var(--text-mid); margin-bottom:18px;">
		Every listing is reviewed before publication. Every transaction is secured through PayFast escrow. Funds are held until buyers confirm receipt, protecting both parties throughout the process.
        </p>
        <p style="color:var(--text-mid);">
          The commission structure is transparent and minimal: 3% on completed sales, with no listing fees, no subscription costs, and no hidden charges.
        </p>
      </div>
      <div style="display:flex; flex-direction:column; gap:1px; background:var(--border-2);">
        <?php
        $facts = [
          ['Established',    '2026'],
          ['Registered in',  'South Africa'],
          ['Commission',     '3% on completed sales'],
          ['Listing fee',    'None'],
          ['Payments',       'PayFast Escrow'],
          ['Review period',  '24–48 hours per submission'],
          ['Support',        'mbombaelizabeth@gmail.com'],
        ];
        foreach ($facts as $f): ?>
        <div style="background:var(--surface); padding:14px 20px; display:flex; justify-content:space-between; align-items:center; gap:20px;">
          <span style="font-size:0.72rem; letter-spacing:0.1em; text-transform:uppercase; color:var(--text-lt);"><?= $f[0] ?></span>
          <span style="font-size:0.86rem; color:var(--text); font-weight:500;"><?= $f[1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section id="seller-guide" style="background:var(--bg-2); padding:80px 0; border-top:1px solid var(--border); border-bottom:1px solid var(--border);">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:16px;">For Sellers</p>
    <h2 style="margin-bottom:40px;">Seller <em><i>Guide</i></em></h2>
    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:1px; background:var(--border-2);">
      <?php
      $guide = [
        ['Submit a Listing', 'Complete the listing form with accurate descriptions, clear photographs, and an honest condition rating. Batch codes for fragrances and hallmarks or certificates for jewellery should be referenced where available.'],
        ['Review Period', 'Each submission is manually reviewed within 24–48 hours. Listings that do not meet platform standards will be returned with guidance. Misleading descriptions or unverifiable claims result in rejection.'],
        ['Sale & Payment', 'When a buyer completes checkout, payment is held in PayFast escrow. The seller is notified to dispatch the item. Once the buyer confirms receipt, the full sale price minus the 3% commission is released to the seller.'],
      ];
      foreach ($guide as $g): ?>
      <div style="background:var(--bg-3); padding:32px 28px;">
        <h4 style="color:var(--gold-lt); font-size:1rem; margin-bottom:12px;"><?= $g[0] ?></h4>
        <p style="font-size:0.78rem; color:var(--text-mid); line-height:1.82;"><?= $g[1] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="fees" style="padding:80px 0;">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:16px;">Transparent Pricing</p>
    <h2 style="margin-bottom:32px;">Fees &amp; Commission</h2>
    <div style="max-width:560px;">
      <div style="display:flex; flex-direction:column; gap:1px; background:var(--border-2);">
        <?php
        $fees = [
          ['Listing fee',          'Free',                     'Always'],
          ['Buyer checkout fee',   'None',                     'Always'],
          ['Seller commission',    '3% of sale price',         'On completed sales only'],
          ['PayFast processing',   'Included in commission',   ''],
          ['Escrow service',       'Included',                 'On every transaction'],
          ['Dispute handling',     'Free',                     'Platform mediated'],
        ];
        foreach ($fees as $f): ?>
        <div style="background:var(--surface); padding:14px 22px; display:grid; grid-template-columns:1.2fr 1fr 1fr; gap:10px; align-items:center;">
          <span style="font-size:0.78rem; color:var(--text-mid);"><?= $f[0] ?></span>
          <span style="font-size:0.84rem; font-weight:500; color:var(--gold);"><?= $f[1] ?></span>
          <span style="font-size:0.72rem; color:var(--text-lt);"><?= $f[2] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <p style="font-size:0.76rem; color:var(--text-lt); margin-top:14px;">
        Example: a listing sold at R 10,000 results in a commission of R 300. The seller receives R 9,700.
      </p>
    </div>
  </div>
</section>

<section id="buyer-protection" style="background:var(--bg-2); padding:80px 0; border-top:1px solid var(--border);">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:16px;">Buyer Safety</p>
    <h2 style="margin-bottom:32px;">Buyer Protection</h2>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:32px;">
      <?php
      $bp = [
        ['Escrow Payments', 'No money reaches the seller until the buyer confirms receipt of the item in the described condition. Payment is always held securely through PayFast.'],
        ['Item Not Received', 'If an item is not delivered within the agreed timeframe, a dispute can be raised. The platform mediates and the buyer receives a full refund if the claim is upheld.'],
        ['Item Not as Described', 'If a received item materially differs from the listing description, the buyer may raise a dispute within 5 days of delivery confirmation. The platform reviews evidence from both parties.'],
        ['Seller Accountability', 'Sellers who receive upheld disputes against them face listing suspension or account removal. A zero-tolerance policy applies to counterfeit goods.'],
      ];
      foreach ($bp as $b): ?>
      <div style="border:1px solid var(--border-2); padding:24px 26px;">
        <h4 style="color:var(--text); margin-bottom:10px;"><?= $b[0] ?></h4>
        <p style="font-size:0.78rem; color:var(--text-mid); line-height:1.82;"><?= $b[1] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="escrow" style="padding:80px 0;">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:16px;">Payment Security</p>
    <h2 style="margin-bottom:32px;">PayFast Escrow</h2>
    <div style="max-width:680px;">
      <p style="color:var(--text-mid); margin-bottom:20px;">
        All transactions on Essence d&rsquo;Or are processed through <strong style="color:var(--text);">PayFast</strong>, one of South Africa&rsquo;s leading payment gateways. The escrow mechanism works as follows:
      </p>
      <ol style="list-style:none; display:flex; flex-direction:column; gap:16px;">
        <?php
        $steps = [
          'Buyer completes checkout. Payment is deducted from their account and held in escrow by PayFast.',
          'Seller is notified of the confirmed sale and dispatches the item within 3 business days.',
          'Buyer receives the item and inspects it against the listing description.',
          'Buyer confirms receipt on the platform. PayFast releases the funds (minus 3% commission) to the seller.',
          'If a dispute arises, the platform mediates. Funds remain in escrow until the dispute is resolved.',
        ];
        foreach ($steps as $i => $step): ?>
        <li style="display:flex; gap:18px; align-items:flex-start;">
          <span style="font-family:var(--font-serif); font-size:1.3rem; color:var(--gold); flex-shrink:0; line-height:1.2;"><?= $i+1 ?></span>
          <p style="font-size:0.82rem; color:var(--text-mid); line-height:1.8; margin:0;"><?= $step ?></p>
        </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section id="contact" style="background:var(--bg-2); padding:80px 0; border-top:1px solid var(--border);">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:16px;">Get in Touch</p>
    <h2 style="margin-bottom:32px;">Contact <em><i>Support</i></em></h2>
    <div style="max-width:480px; display:flex; flex-direction:column; gap:16px;">
      <div style="border:1px solid var(--border-2); padding:20px 22px;">
        <div style="font-size:0.62rem; letter-spacing:0.2em; text-transform:uppercase; color:var(--gold); margin-bottom:6px;">Email</div>
        <a href="mailto:admin@essencedor.co.za" style="font-size:0.88rem; color:var(--text);">mbombaelizabeth@gmail.com</a>
      </div>
      <div style="border:1px solid var(--border-2); padding:20px 22px;">
        <div style="font-size:0.62rem; letter-spacing:0.2em; text-transform:uppercase; color:var(--gold); margin-bottom:6px;">Response Time</div>
        <span style="font-size:0.88rem; color:var(--text-mid);">Within 1–2 business days</span>
      </div>
      <div style="border:1px solid var(--border-2); padding:20px 22px;">
        <div style="font-size:0.62rem; letter-spacing:0.2em; text-transform:uppercase; color:var(--gold); margin-bottom:6px;">Dispute Resolution</div>
        <span style="font-size:0.88rem; color:var(--text-mid);">All disputes are handled through the platform dashboard.</span>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
