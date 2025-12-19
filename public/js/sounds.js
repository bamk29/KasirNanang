function playErrorSound() {
    var audio = new Audio('/sounds/error.mp3');
    audio.play().catch(function (error) {
        console.log('Audio playback failed:', error);
    });
}

function playSuccessSound() {
    var audio = new Audio('/sounds/success.mp3');
    audio.play().catch(function (error) {
        console.log('Audio playback failed:', error);
    });
}
