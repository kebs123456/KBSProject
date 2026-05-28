import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const studentForm = document.getElementById('studentForm');

    if (!studentForm) {
        return;
    }

    const tableBody = document.getElementById('studentsTableBody');
    const message = document.getElementById('ajaxMessage');
    const formTitle = document.getElementById('formTitle');
    const saveButton = document.getElementById('saveStudentBtn');
    const recordId = document.getElementById('studentRecordId');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const syncKey = 'students-table-updated-at';
    let lastSyncValue = null;

    function showMessage(type, text) {
        message.className = `ajax-message ${type}`;
        message.textContent = text;
    }

    function clearMessage() {
        message.className = 'ajax-message';
        message.textContent = '';
    }

    function validationMessage(error) {
        if (error?.errors) {
            return Object.values(error.errors).flat().join(' ');
        }

        return error?.message || 'Something went wrong. Please try again.';
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function resetForm() {
        studentForm.reset();
        recordId.value = '';
        document.querySelectorAll('.create-only-field').forEach((field) => {
            field.style.display = '';
        });
        formTitle.textContent = 'Add Student';
        saveButton.innerHTML = '<i class="bi bi-save"></i>Save Student';
    }

    function studentRow(student) {
        const encodedStudent = encodeURIComponent(JSON.stringify(student));

        return `
            <tr data-id="${student.id}">
                <td>${student.id}</td>
                <td>${escapeHtml(student.user_account_id || 'No Account')}</td>
                <td>${escapeHtml(student.student_id)}</td>
                <td>${escapeHtml(student.first_name)}</td>
                <td>${escapeHtml(student.last_name)}</td>
                <td>${escapeHtml(student.degree ? student.degree.degree_title : 'No Degree')}</td>
                <td>${escapeHtml(student.email)}</td>
                <td>
                    <div class="actions">
                        <a class="btn btn-success" href="/students/${student.id}">
                            <i class="bi bi-eye"></i>View
                        </a>
                        <button type="button" class="btn btn-warning edit-student" data-student="${encodedStudent}">
                            <i class="bi bi-pencil-square"></i>Edit
                        </button>
                        <button type="button" class="btn btn-danger delete-student" data-id="${student.id}">
                            <i class="bi bi-trash"></i>Delete
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
                ...(options.headers || {}),
            },
            ...options,
        });

        const contentType = response.headers.get('content-type') || '';
        const body = contentType.includes('application/json') ? await response.json() : null;

        if (!response.ok) {
            throw body || { message: `Request failed with status ${response.status}.` };
        }

        return body;
    }

    async function loadStudents() {
        tableBody.innerHTML = '<tr><td colspan="8" class="loading-row">Loading students...</td></tr>';

        try {
            const response = await request('/students/ajax/list');
            const students = response.students || [];

            if (!students.length) {
                tableBody.innerHTML = '<tr><td colspan="8" class="loading-row">No student records found.</td></tr>';
                return;
            }

            tableBody.innerHTML = students.map(studentRow).join('');
        } catch (error) {
            tableBody.innerHTML = '<tr><td colspan="8" class="loading-row">Unable to load students. Please refresh or login again.</td></tr>';
            showMessage('error', validationMessage(error));
        }
    }

    function syncOtherOpenPages() {
        localStorage.setItem(syncKey, Date.now().toString());
    }

    studentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearMessage();

        const id = recordId.value;
        const url = id ? `/students/${id}` : '/students';
        const formData = new FormData(studentForm);

        if (id) {
            formData.append('_method', 'PUT');
        }

        try {
            const response = await request(url, {
                method: 'POST',
                body: formData,
            });

            showMessage('success', response.message);
            resetForm();
            await loadStudents();
            syncOtherOpenPages();
        } catch (error) {
            showMessage('error', validationMessage(error));
        }
    });

    document.getElementById('resetStudentBtn')?.addEventListener('click', () => {
        clearMessage();
        resetForm();
    });

    tableBody.addEventListener('click', async (event) => {
        const editButton = event.target.closest('.edit-student');
        const deleteButton = event.target.closest('.delete-student');

        if (editButton) {
            const student = JSON.parse(decodeURIComponent(editButton.dataset.student));

            clearMessage();
            recordId.value = student.id;
            document.getElementById('student_id').value = student.student_id || '';
            document.getElementById('first_name').value = student.first_name || '';
            document.getElementById('last_name').value = student.last_name || '';
            document.getElementById('address').value = student.address || '';
            document.getElementById('contact_number').value = student.contact_number || '';
            document.getElementById('email').value = student.email || '';
            document.getElementById('degree_id').value = student.degree_id || '';
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            document.querySelectorAll('.create-only-field').forEach((field) => {
                field.style.display = 'none';
            });
            formTitle.textContent = `Update ${student.first_name} ${student.last_name}`;
            saveButton.innerHTML = '<i class="bi bi-check2-circle"></i>Update Student';
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        if (deleteButton) {
            if (!confirm('Are you sure you want to delete this student?')) {
                return;
            }

            clearMessage();

            try {
                const formData = new FormData();
                formData.append('_method', 'DELETE');

                const response = await request(`/students/${deleteButton.dataset.id}`, {
                    method: 'POST',
                    body: formData,
                });

                showMessage('success', response.message);
                await loadStudents();
                syncOtherOpenPages();
            } catch (error) {
                showMessage('error', validationMessage(error));
            }
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === syncKey && event.newValue !== lastSyncValue) {
            lastSyncValue = event.newValue;
            loadStudents();
        }
    });

    loadStudents();
});
