@extends('vendor.layout.app')

@section('title', 'Dashboard')

@section('content')
<div class="demo-dashboard">
	<header class="dashboard-header">
		<div><h1>Store dashboard</h1><p>Here’s an overview of your store’s performance.</p></div>
		<div class="dashboard-date">📅 &nbsp; Monday, 24 June 2024</div>
	</header>

	<section class="dashboard-grid dashboard-stats" aria-label="Store statistics">
		<article class="dashboard-card"><div class="stat-label">Total revenue <span class="stat-icon">$</span></div><div class="stat-value">$12,845</div><div class="stat-note"><span class="stat-up">↑ 12.8%</span> compared to last month</div></article>
		<article class="dashboard-card"><div class="stat-label">Total orders <span class="stat-icon">▤</span></div><div class="stat-value">356</div><div class="stat-note"><span class="stat-up">↑ 8.2%</span> compared to last month</div></article>
		<article class="dashboard-card"><div class="stat-label">Products <span class="stat-icon">◇</span></div><div class="stat-value">48</div><div class="stat-note">42 active &nbsp;·&nbsp; 6 drafts</div></article>
		<article class="dashboard-card"><div class="stat-label">Customers <span class="stat-icon">♙</span></div><div class="stat-value">1,284</div><div class="stat-note"><span class="stat-up">↑ 5.4%</span> compared to last month</div></article>
	</section>

	<section class="dashboard-grid dashboard-main">
		<article class="dashboard-card">
			<div class="card-heading"><h2>Revenue overview</h2><a href="#revenue">This week ▾</a></div>
			<div class="revenue-total">$3,248 <small>↑ 9.6% this week</small></div>
			<div class="revenue-chart" role="img" aria-label="Revenue trending upward over the week">
				<svg viewBox="0 0 700 160" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="revenueFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#00737A" stop-opacity=".2"/><stop offset="1" stop-color="#00737A" stop-opacity="0"/></linearGradient></defs><path d="M0 128 C55 118 65 134 110 107 S175 118 220 86 S285 96 330 76 S390 92 440 58 S505 78 550 47 S615 59 700 18 L700 160 L0 160Z" fill="url(#revenueFill)"/><path d="M0 128 C55 118 65 134 110 107 S175 118 220 86 S285 96 330 76 S390 92 440 58 S505 78 550 47 S615 59 700 18" fill="none" stroke="#00737A" stroke-width="3" vector-effect="non-scaling-stroke"/></svg>
			</div>
			<div class="chart-days"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div>
		</article>
		<article class="dashboard-card">
			<div class="card-heading"><h2>Recent activity</h2><a href="#activity">View all</a></div>
			<div class="activity-list">
				<div class="activity-item"><span class="activity-icon">＋</span><div class="activity-copy"><strong>New order received</strong><span>Order #MV-2048 · 12 min ago</span></div><span class="activity-amount">+$84.00</span></div>
				<div class="activity-item"><span class="activity-icon">♙</span><div class="activity-copy"><strong>New customer signed up</strong><span>Jamie Wilson · 48 min ago</span></div></div>
				<div class="activity-item"><span class="activity-icon">★</span><div class="activity-copy"><strong>New product review</strong><span>“Love the quality!” · 2 hours ago</span></div></div>
				<div class="activity-item"><span class="activity-icon">✓</span><div class="activity-copy"><strong>Order marked as shipped</strong><span>Order #MV-2041 · 3 hours ago</span></div></div>
			</div>
		</article>
	</section>

	<section class="dashboard-card">
		<div class="card-heading"><h2>Recent orders</h2><a href="#orders">View all orders →</a></div>
		<div class="orders-wrap"><table class="orders-table">
			<thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
			<tbody>
				<tr><td>#MV-2048</td><td>Jamie Wilson</td><td>Jun 24, 2024</td><td>$84.00</td><td><span class="order-status">Completed</span></td></tr>
				<tr><td>#MV-2047</td><td>Morgan Lee</td><td>Jun 24, 2024</td><td>$129.50</td><td><span class="order-status processing">Processing</span></td></tr>
				<tr><td>#MV-2046</td><td>Taylor Smith</td><td>Jun 23, 2024</td><td>$56.00</td><td><span class="order-status">Completed</span></td></tr>
				<tr><td>#MV-2045</td><td>Jordan Davis</td><td>Jun 23, 2024</td><td>$212.00</td><td><span class="order-status processing">Processing</span></td></tr>
			</tbody>
		</table></div>
	</section>
</div>
@endsection
