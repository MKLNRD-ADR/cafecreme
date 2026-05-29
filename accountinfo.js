function previewImage(event) {
    var reader = new FileReader();
    reader.onload = function() {
        var output = document.querySelector('.circle img');
        output.src = reader.result;
    };
    reader.readAsDataURL(event.target.files[0]);
}


document.getElementById('profileLink').addEventListener('click', function() {
    document.getElementById('profileSection').style.display = 'block';
    document.getElementById('securitySection').style.display = 'none';
});

document.getElementById('securityLink').addEventListener('click', function() {
    document.getElementById('profileSection').style.display = 'none';
    document.getElementById('securitySection').style.display = 'block';
});