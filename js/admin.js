function addRedSocial() {
    const container = document.getElementById('redes-cont');
    const div = document.createElement('div');
    div.className = 'red-row';
    div.innerHTML = `
        <input type="text" name="red_nom[]" placeholder="Red">
        <input type="url" name="red_url[]" placeholder="URL">
        <button type="button" class="btn btn-red" onclick="this.parentElement.remove()">X</button>
    `;
    container.appendChild(div);
}