// Sidebar toggle
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const btn = document.getElementById('toggleBtn');
    sidebar.classList.toggle('collapsed');
    // Update button icon for clarity
    if(sidebar.classList.contains('collapsed')){
        if(btn) btn.textContent = '»';
    } else {
        if(btn) btn.textContent = '☰';
    }
}



// Logout placeholder
function logout() {
    alert("Logged out! (Backend will handle this later)");
}
