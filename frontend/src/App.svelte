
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
    let completedTasks = $derived(
        tasks.filter((task) => task.done).length
    );
    let pendingTasks = $derived(totalTasks - completedTasks);


    // Učitavanje zadataka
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


    // Dodavanje novog zadatka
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
                throw new Error(
                    data.error || 'Greška pri dodavanju zadatka.'
                );
            }

            tasks = [...tasks, data];

            newTitle = '';
            newPriority = 'Srednji';

        } catch (err) {
            errorMsg = err instanceof Error
                ? err.message
                : 'Greška pri dodavanju zadatka.';

        } finally {
            submitting = false;
        }
    }


    // Promena statusa zadatka
    async function toggleTask(task) {
        if (busyTaskIds.includes(task.id)) return;

        busyTaskIds = [...busyTaskIds, task.id];
        errorMsg = '';

        try {
            const res = await fetch(
                `${API_URL}?id=${encodeURIComponent(task.id)}`,
                {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        done: !task.done
                    })
                }
            );

            const data = await res.json();

            if (!res.ok) {
                throw new Error(
                    data.error || 'Nije moguće promeniti status zadatka.'
                );
            }

            tasks = tasks.map((item) =>
                item.id === task.id ? data : item
            );

        } catch (err) {
            errorMsg = err instanceof Error
                ? err.message
                : 'Greška pri promeni statusa zadatka.';

        } finally {
            busyTaskIds = busyTaskIds.filter(
                (id) => id !== task.id
            );
        }
    }


    // Brisanje zadatka
    async function deleteTask(task) {
        if (busyTaskIds.includes(task.id)) return;

        const confirmed = window.confirm(
            `Da li ste sigurni da želite da obrišete zadatak "${task.title}"?`
        );

        if (!confirmed) return;

        busyTaskIds = [...busyTaskIds, task.id];
        errorMsg = '';

        try {
            const res = await fetch(
                `${API_URL}?id=${encodeURIComponent(task.id)}`,
                {
                    method: 'DELETE'
                }
            );

            const data = await res.json();

            if (!res.ok) {
                throw new Error(
                    data.error || 'Nije moguće obrisati zadatak.'
                );
            }

            tasks = tasks.filter(
                (item) => item.id !== task.id
            );

        } catch (err) {
            errorMsg = err instanceof Error
                ? err.message
                : 'Greška pri brisanju zadatka.';

        } finally {
            busyTaskIds = busyTaskIds.filter(
                (id) => id !== task.id
            );
        }
    }


    // Određivanje boje prioriteta
    function getPriorityColor(priority) {
        switch (priority) {
            case 'Visok':
                return '#c0392b';

            case 'Nizak':
                return '#27834a';

            default:
                return '#a66b12';
        }
    }


    // Automatsko učitavanje zadataka
    $effect(() => {
        loadTasks();
    });

</script>


<main style="max-width: 500px; margin: 2rem auto; padding: 0 12px; font-family: sans-serif;">

    <h1>Timski Task Board (Svelte 5 + PHP)</h1>

    <p>
        Ukupno: <strong>{totalTasks}</strong> |
        Završeno: <strong>{completedTasks}</strong> |
        Na čekanju: <strong>{pendingTasks}</strong>
    </p>


    <!-- Forma za dodavanje zadataka -->
    <form
        onsubmit={addTask}
        style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;"
    >

        <input
            type="text"
            bind:value={newTitle}
            placeholder="Unesite novi zadatak..."
            maxlength="150"
            required
            style="padding: 0.5rem;"
        />

        <select
            bind:value={newPriority}
            style="padding: 0.5rem;"
        >
            <option value="Nizak">Nizak prioritet</option>
            <option value="Srednji">Srednji prioritet</option>
            <option value="Visok">Visok prioritet</option>
        </select>

        <button
            type="submit"
            disabled={submitting}
            style="padding: 0.5rem 1rem; cursor: pointer;"
        >
            {submitting ? 'Dodavanje...' : 'Dodaj zadatak'}
        </button>

    </form>


    <!-- Prikaz greške -->
    {#if errorMsg}
        <p style="color: red;">
            {errorMsg}
        </p>
    {/if}


    <!-- Prikaz zadataka -->
    {#if loading}

        <p>Učitavanje zadataka...</p>

    {:else if tasks.length === 0}

        <p>Trenutno nema zadataka.</p>

    {:else}

        <ul style="list-style: none; padding: 0;">

            {#each tasks as task (task.id)}

                <li
                    style="padding: 0.75rem; border-bottom: 1px solid #ddd;"
                >

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">

                        <input
                            type="checkbox"
                            checked={!!task.done}
                            disabled={busyTaskIds.includes(task.id)}
                            onchange={() => toggleTask(task)}
                        />

                        <span
                            style:color={task.done ? '#888' : '#222'}
                            style:textDecoration={task.done ? 'line-through' : 'none'}
                        >
                            {task.title}
                        </span>

                    </div>


                    <div style="margin-top: 0.5rem; display: flex; align-items: center; justify-content: space-between;">

                        <span style="font-size: 13px; color: {getPriorityColor(task.priority ?? 'Srednji')};">
                            Prioritet: {task.priority ?? 'Srednji'}
                        </span>

                        <button
                            type="button"
                            onclick={() => deleteTask(task)}
                            disabled={busyTaskIds.includes(task.id)}
                            style="padding: 0.3rem 0.6rem; cursor: pointer;"
                        >
                            Obriši
                        </button>

                    </div>

                </li>

            {/each}

        </ul>

    {/if}

</main>
