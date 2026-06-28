// Modal functions
function openModal(modalId) {
  document.getElementById(modalId).classList.add("show")
}

function closeModal(modalId) {
  document.getElementById(modalId).classList.remove("show")
}

// Close modal when clicking outside
window.onclick = (event) => {
  if (event.target.classList.contains("modal")) {
    event.target.classList.remove("show")
  }
}

// Show message
function showMessage(message, type = "success") {
  const messageDiv = document.querySelector(".message")
  if (messageDiv) {
    messageDiv.textContent = message
    messageDiv.className = `message show ${type}`
    setTimeout(() => {
      messageDiv.classList.remove("show")
    }, 3000)
  }
}

// Delete confirmation
function confirmDelete(id, type) {
  if (confirm(`Are you sure you want to delete this ${type}?`)) {
    deleteRecord(id, type)
  }
}

function deleteRecord(id, type) {
  // Implementation will be in individual pages
  console.log(`Deleting ${type} with ID: ${id}`)
}

