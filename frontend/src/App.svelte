<script>
	const API_URL = 'https://cai-lab1-2-07tp.onrender.com';

	let tasks = $state([]);
	let newTitle = $state('');
	let newPriority = $state('Srednji');
	let loading = $state(true);
	let submitting = $state(false);
	let errorMsg = $state('');
	let busyTaskIds = $state([]);

	let totalTasks = $derived(tasks.length);
	let completedTasks = $derived(tasks.filter((task) => task.done).length);
	let pendingTasks = $derived(totalTasks - completedTasks);

	async function loadTasks() {
		try {
			const res = await fetch(API_URL);

			if (!res.ok) {
				throw new Error('Greška pri učitavanju zadataka.');
			}

			tasks = await res.json();
			errorMsg = '';
		} catch (err) {
			errorMsg = 'Nije moguće povezati se sa PHP API-jem. Proverite da li server radi.';
		} finally {
			loading = false;
		}
	}

	async function addTask(e) {
		e.preventDefault();

		const title = newTitle.trim();

		if (!title || submitting) return;

		submitting = true;
		errorMsg = '';

		try {
			const res = await fetch(API_URL, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({
					title,
					priority: newPriority
				})
			});

			const data = await res.json();

			if (!res.ok) {
				throw new Error(data.error || 'Greška pri dodavanju zadatka.');
			}

			tasks = [...tasks, data];
			newTitle = '';
			newPriority = 'Srednji';
		} catch (err) {
			errorMsg = err.message || 'Greška pri dodavanju zadatka.';
		} finally {
			submitting = false;
		}
	}

	async function toggleTask(task) {
		if (busyTaskIds.includes(task.id)) return;

		busyTaskIds = [...busyTaskIds, task.id];
		errorMsg = '';

		try {
			const res = await fetch(`${API_URL}?id=${encodeURIComponent(task.id)}`, {
				method: 'PATCH',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({
					done: !task.done
				})
			});

			const data = await res.json();

			if (!res.ok) {
				throw new Error(data.error || 'Nije moguće promeniti status zadatka.');
			}

			tasks = tasks.map((item) => (item.id === task.id ? data : item));
		} catch (err) {
			errorMsg = err.message || 'Greška pri promeni statusa zadatka.';
		} finally {
			busyTaskIds = busyTaskIds.filter((id) => id !== task.id);
		}
	}

	async function deleteTask(task) {
		if (busyTaskIds.includes(task.id)) return;

		const confirmed = window.confirm(
			`Da li ste sigurni da želite da obrišete zadatak "${task.title}"?`
		);

		if (!confirmed) return;

		busyTaskIds = [...busyTaskIds, task.id];
		errorMsg = '';

		try {
			const res = await fetch(`${API_URL}?id=${encodeURIComponent(task.id)}`, {
				method: 'DELETE'
			});

			const data = await res.json();

			if (!res.ok) {
				throw new Error(data.error || 'Nije moguće obrisati zadatak.');
			}

			tasks = tasks.filter((item) => item.id !== task.id);
		} catch (err) {
			errorMsg = err.message || 'Greška pri brisanju zadatka.';
		} finally {
			busyTaskIds = busyTaskIds.filter((id) => id !== task.id);
		}
	}

	function getPriorityClass(priority) {
		switch (priority) {
			case 'Visok':
				return 'high';
			case 'Nizak':
				return 'low';
			default:
				return 'medium';
		}
	}

	$effect(() => {
		loadTasks();
	});
</script>

<svelte:head>
	<title>Task Board | Timski projekat</title>
	<meta
		name="description"
		content="Aplikacija za organizaciju i praćenje timskih zadataka."
	/>
</svelte:head>

<main class="page">
	<div class="topbar">
		<div class="container bar">
			
			<div class="tech">&lt;/&gt; Svelte 5 + PHP</div>
		</div>
	</div>

	<div class="container">
		<header>
			<h1>Task Board</h1>
			<p class="subtitle">Pregled i upravljanje zadacima.</p>
		</header>

		<section class="statistics">
			<div class="stat total">
				<span>Ukupno zadataka</span>
				<strong>{totalTasks}</strong>
			</div>
			<div class="stat pending">
				<span>Na čekanju</span>
				<strong>{pendingTasks}</strong>
			</div>
			<div class="stat finished">
				<span>Završeno</span>
				<strong>{completedTasks}</strong>
			</div>
		</section>

		<div class="columns">
			<section class="panel">
				<div class="section-heading">
					<div>
						<h2>Lista zadataka</h2>
						<p>Pregled svih unetih obaveza.</p>
					</div>
					<span class="task-count">{totalTasks} zadataka</span>
				</div>

				{#if errorMsg}
					<div class="error-message" role="alert">{errorMsg}</div>
				{/if}

				{#if loading}
					<p class="message">Učitavanje zadataka...</p>
				{:else if tasks.length === 0}
					<p class="message">Trenutno nema zadataka.</p>
				{:else}
					<div class="row table-head">
						<span>Status</span>
						<span>Zadatak</span>
						<span>Prioritet</span>
						<span>Akcije</span>
					</div>

					{#each tasks as task (task.id)}
						<article class="row">
							<input
								type="checkbox"
								checked={!!task.done}
								disabled={busyTaskIds.includes(task.id)}
								onchange={() => toggleTask(task)}
								aria-label={`Označi zadatak "${task.title}" kao ${task.done ? 'nezavršen' : 'završen'}`}
							/>

							<span class="task-title" class:completed={task.done}>
								{task.title}
							</span>

							<span>
								<span class="badge" class:high={task.priority === 'Visok'}
									class:medium={!task.priority || task.priority === 'Srednji'}
									class:low={task.priority === 'Nizak'}>
									{task.priority ?? 'Srednji'}
								</span>
							</span>

							<span class="actions">
								<button
									type="button"
									class="delete-button"
									onclick={() => deleteTask(task)}
									disabled={busyTaskIds.includes(task.id)}
									aria-label={`Obriši zadatak "${task.title}"`}
									title="Obriši zadatak"
								>
									Obriši
								</button>
							</span>
						</article>
					{/each}
				{/if}
			</section>

			<section class="panel form-panel">
				<h2>Novi zadatak</h2>
				<p>Unesite podatke za novi zadatak.</p>

				<form onsubmit={addTask}>
					<label for="title">Naziv zadatka</label>
					<input
						id="title"
						type="text"
						bind:value={newTitle}
						placeholder="Npr. Završiti frontend..."
						maxlength="150"
						required
					/>

					<label for="priority">Prioritet</label>
					<select id="priority" bind:value={newPriority}>
						<option value="Nizak">Nizak</option>
						<option value="Srednji">Srednji</option>
						<option value="Visok">Visok</option>
					</select>

					<button type="submit" disabled={submitting}>
						{submitting ? 'Dodavanje...' : '+ Dodaj zadatak'}
					</button>
				</form>
			</section>
		</div>

		<footer>Timski razvoj softvera · GitHub Flow · CI/CD</footer>
	</div>
</main>

<style>
	:global(*) {
		box-sizing: border-box;
	}

	:global(body) {
		margin: 0;
		background: #f5f7fa;
		color: #17263a;
		font-family: 'Segoe UI', system-ui, sans-serif;
	}

	.page {
		min-height: 100vh;
	}

	.container {
		max-width: 1360px;
		margin: 0 auto;
		padding: 0 24px;
	}

	.topbar {
		background: #17263a;
		color: #fff;
	}

	.bar,
	.brand {
		display: flex;
		align-items: center;
		gap: 12px;
	}

	.bar {
		justify-content: space-between;
		min-height: 62px;
	}

	.brand {
		font-weight: 600;
	}

	.logo {
		background: #2f4764;
		border-radius: 6px;
		padding: 6px 11px;
	}

	.tech {
		border: 1px solid #4b5f7a;
		border-radius: 5px;
		padding: 8px 14px;
		font: 14px monospace;
	}

	header {
		padding: 50px 0 12px;
	}

	h1 {
		margin: 0 0 8px;
		font-size: 48px;
		letter-spacing: -1px;
	}

	h2 {
		margin: 0 0 6px;
		font-size: 21px;
	}

	p {
		color: #52627a;
	}

	.subtitle {
		font-size: 18px;
	}

	.statistics,
	.panel {
		background: #fff;
		border: 1px solid #d8dfe9;
		border-radius: 8px;
	}

	.statistics {
		display: grid;
		grid-template-columns: repeat(3, 1fr);
		margin-bottom: 30px;
	}

	.stat {
		padding: 20px 25px;
		color: #52627a;
	}

	.stat + .stat {
		border-left: 1px solid #d8dfe9;
	}

	.stat span::before {
		content: '●';
		margin-right: 8px;
		color: #2454a8;
	}

	.pending span::before {
		color: #a86a10;
	}

	.finished span::before {
		color: #2c7048;
	}

	.stat strong {
		display: block;
		margin-top: 6px;
		font-size: 32px;
		color: #17263a;
	}

	.columns {
		display: grid;
		grid-template-columns: minmax(0, 1fr) 400px;
		gap: 25px;
		align-items: start;
	}

	.panel {
		overflow: hidden;
	}

	.section-heading {
		display: flex;
		justify-content: space-between;
		align-items: start;
		gap: 12px;
		padding: 24px 25px 8px;
	}

	.task-count {
		background: #edf0f5;
		border-radius: 5px;
		padding: 6px 10px;
		font-size: 13px;
		white-space: nowrap;
	}

	.row {
		display: grid;
		grid-template-columns: 55px minmax(0, 1fr) 125px 100px;
		gap: 16px;
		align-items: center;
		padding: 0 25px;
		min-height: 76px;
		border-top: 1px solid #d8dfe9;
	}

	.table-head {
		min-height: 50px;
		background: #f2f5f9;
		color: #52627a;
		font-weight: 600;
		font-size: 14px;
	}

	.row input {
		width: 22px;
		height: 22px;
		margin: 0;
		accent-color: #2454a8;
		cursor: pointer;
	}

	.row input:disabled {
		cursor: wait;
	}

	.task-title {
		font-weight: 600;
		overflow-wrap: anywhere;
	}

	.completed {
		color: #6b7890;
		text-decoration: line-through;
	}

	.badge {
		display: inline-block;
		padding: 6px 10px;
		border-radius: 5px;
		font-size: 13px;
		font-weight: 600;
		white-space: nowrap;
	}

	.high {
		background: #fce8e8;
		color: #a33333;
	}

	.medium {
		background: #fcf0db;
		color: #805009;
	}

	.low {
		background: #e5f3eb;
		color: #22653f;
	}

	.actions {
		display: flex;
		justify-content: flex-start;
	}

	.delete-button {
		padding: 8px 12px;
		border: 1px solid #d9aaaa;
		border-radius: 5px;
		background: #fff;
		color: #a33333;
		font: inherit;
		font-size: 13px;
		font-weight: 600;
		cursor: pointer;
	}

	.delete-button:hover:not(:disabled) {
		background: #fce8e8;
	}

	.delete-button:disabled {
		opacity: 0.5;
		cursor: not-allowed;
	}

	.message {
		padding: 10px 25px;
	}

	.error-message {
		margin: 10px 25px;
		padding: 12px;
		border-radius: 6px;
		background: #fce8e8;
		color: #a33333;
	}

	.form-panel {
		padding: 25px;
	}

	form {
		display: flex;
		flex-direction: column;
	}

	label {
		margin: 10px 0 7px;
		font-weight: 600;
		font-size: 14px;
	}

	form input,
	select {
		width: 100%;
		height: 54px;
		padding: 0 15px;
		border: 1px solid #8794a8;
		border-radius: 6px;
		background: #fff;
		font: inherit;
	}

	form button {
		margin-top: 18px;
		height: 55px;
		border: 0;
		border-radius: 6px;
		background: #2454a8;
		color: #fff;
		font: inherit;
		font-weight: 600;
		cursor: pointer;
	}

	form button:hover:not(:disabled) {
		background: #1c448a;
	}

	form button:disabled {
		opacity: 0.65;
		cursor: not-allowed;
	}

	footer {
		padding: 25px 0;
		text-align: center;
		font-size: 12px;
		color: #6b7890;
	}

	@media (max-width: 900px) {
		.columns {
			grid-template-columns: minmax(0, 1fr);
		}
	}

	@media (max-width: 600px) {
		.container {
			padding: 0 14px;
		}

		header {
			padding-top: 24px;
		}

		h1 {
			font-size: 36px;
		}

		.stat {
			padding: 14px 10px;
			font-size: 12px;
		}

		.table-head {
			display: none;
		}

		.row {
			grid-template-columns: 30px minmax(0, 1fr);
			padding: 14px;
			gap: 10px;
		}

		.task-title,
		.row > span:not(.task-title) {
			grid-column: 2;
		}

		.row > input {
			grid-row: 1 / span 3;
		}

		.actions {
			grid-column: 2;
		}
	}
</style>