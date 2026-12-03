
var quillPL = new Quill("#editorPL", {
    theme: "snow",
    placeholder: "Wpisz opis produktu...",
    modules: {
        toolbar: [
            [{ header: [1, 2, false] }],
            ["bold", "italic", "underline"],
            [{ list: "ordered" }, { list: "bullet" }],
            ["link", "image"],
            ["clean"]
        ]
    }
});

var quillEN = new Quill("#editorEN", {
    theme: "snow",
    placeholder: "Wpisz opis produktu...",
    modules: {
        toolbar: [
            [{ header: [1, 2, false] }],
            ["bold", "italic", "underline"],
            [{ list: "ordered" }, { list: "bullet" }],
            ["link", "image"],
            ["clean"]
        ]
    }
});

document.querySelector('#edytujProduktForm').addEventListener('submit', function() {
    var descriptionContentPL = quillPL.root.innerHTML;
    var descriptionContentEN = quillEN.root.innerHTML;

    document.querySelector('#hiddenDescriptionPL').value = descriptionContentPL;
    document.querySelector('#hiddenDescriptionEN').value = descriptionContentEN;
    });