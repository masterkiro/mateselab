const express = require("express");
const multer = require("multer");
const fs = require("fs");
const { google } = require("googleapis");

const app = express();
const upload = multer({ dest: "uploads/" });

const creds = require("./coastal-mercury-486509-k8-c710955869a5.json");

// Google Auth
const auth = new google.auth.JWT(
  creds.client_email,
  null,
  creds.private_key,
  [
    "https://www.googleapis.com/auth/spreadsheets",
    "https://www.googleapis.com/auth/drive"
  ]
);

const sheets = google.sheets({ version: "v4", auth });
const drive = google.drive({ version: "v3", auth });

// === CONFIG ===
const SPREADSHEET_ID = "ISI_SPREADSHEET_ID";
const DRIVE_FOLDER_ID = "ISI_FOLDER_ID";

// Serve HTML
app.use(express.static("public"));

// Handle form submit
app.post("/submit", upload.fields([
  { name: "payment", maxCount: 1 },
  { name: "abstract", maxCount: 1 }
]), async (req, res) => {

  try {
    const data = req.body;

    // Upload file to Driven
    async function uploadToDrive(file) {
      const response = await drive.files.create({
        requestBody: {
          name: file.originalname,
          parents: [DRIVE_FOLDER_ID]
        },
        media: {
          body: fs.createReadStream(file.path)
        }
      });

      fs.unlinkSync(file.path); // delete temp file

      return `https://drive.google.com/file/d/${response.data.id}/view`;
    }

    const paymentLink = await uploadToDrive(req.files.payment[0]);
    const abstractLink = await uploadToDrive(req.files.abstract[0]);

    // Save to Spreadsheet
    await sheets.spreadsheets.values.append({
      spreadsheetId: SPREADSHEET_ID,
      range: "Sheet1!A:Z",
      valueInputOption: "USER_ENTERED",
      requestBody: {
        values: [[
          data.first_name,
          data.last_name,
          data.email,
          data.phone,
          data.institution,
          data.participant,
          data.nationality,
          data.country,
          data.sub_topic,
          data.presence,
          data.information_source,
          paymentLink,
          abstractLink,
          new Date().toLocaleString()
        ]]
      }
    });

    res.send("Submission berhasil! Data tersimpan.");

  } catch (err) {
    console.error(err);
    res.status(500).send("Error submit data");
  }
});

// Start server
app.listen(3000, () => {
  console.log("Server running at http://localhost:3000");
});
