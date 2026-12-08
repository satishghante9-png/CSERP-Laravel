; =====================================================================
; CampusSetuERP - Windows installer (Inno Setup 7)
; Developed by SAISCOM – AI SaaS LAB (https://saiscom.in)
; Build with installer\build-installer.ps1 (it stages the files and
; generates build-defines.iss from runtime-manifest.json).
; =====================================================================

#include "build-defines.iss"

#define AppName "CampusSetuERP"
#define AppPublisher "SAISCOM – AI SaaS LAB"
#define AppUrl "https://saiscom.in"

[Setup]
AppId={{6F1C2B7E-9C4D-4E8A-B2F1-CA5E7E0E2B10}
AppName={#AppName}
AppVersion={#AppVersion}
AppVerName={#AppName} {#AppVersion}
AppPublisher={#AppPublisher}
AppPublisherURL={#AppUrl}
AppSupportURL={#AppUrl}
AppUpdatesURL={#AppUrl}
AppCopyright=Copyright (C) 2026 {#AppPublisher}
VersionInfoVersion={#AppVersion}.0
VersionInfoCompany={#AppPublisher}
VersionInfoDescription={#AppName} Setup
VersionInfoProductName={#AppName}
VersionInfoProductVersion={#AppVersion}
DefaultDirName={autopf}\{#AppName}
DisableDirPage=yes
DisableWelcomePage=no
DisableReadyPage=no
DisableReadyMemo=no
DefaultGroupName={#AppName}
DisableProgramGroupPage=yes
UsePreviousAppDir=yes
PrivilegesRequired=admin
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0.17763
OutputDir={#OutputDir}
OutputBaseFilename=CampusSetuERP-Setup
SetupIconFile={#Stage}\CampusSetuERP.ico
UninstallDisplayIcon={app}\CampusSetuERP.ico
UninstallDisplayName={#AppName} {#AppVersion}
LicenseFile={#Stage}\docs\LICENSE.txt
Compression=lzma2/ultra64
SolidCompression=yes
LZMANumBlockThreads=4
WizardStyle=modern
WizardSizePercent=110
SetupLogging=yes
CloseApplications=no
RestartApplications=no
AllowNoIcons=no
ShowLanguageDialog=no
SetupMutex=CampusSetuERPSetupMutex
SignedUninstaller=no

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Messages]
WelcomeLabel2=This will install [name/ver] on your computer.%n%nCampusSetuERP is a complete college management system. Setup installs everything it needs (web server, PHP and database); you do not need XAMPP, PHP or MySQL.%n%nAn internet connection is needed during setup to download the required components (about 150 MB). Afterwards CampusSetuERP works without internet.%n%nClose other programs before continuing.
FinishedHeadingLabel=CampusSetuERP is ready

[Files]
; The application (Laravel, production libraries only)
Source: "{#Stage}\webapp\*"; DestDir: "{app}\webapp"; Flags: ignoreversion recursesubdirs createallsubdirs
; Installer and maintenance scripts
Source: "{#Stage}\setup\*"; DestDir: "{app}\setup"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "{#Stage}\tools\*"; DestDir: "{app}\tools"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "{#Stage}\docs\*"; DestDir: "{app}\docs"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "{#Stage}\CampusSetuERP.ico"; DestDir: "{app}"; Flags: ignoreversion
; Apache web server (verified, carried inside the EXE; checked again before use)
Source: "{#Stage}\bundle\{#ApacheFile}"; DestDir: "{app}\setup\bundle"; Flags: ignoreversion deleteafterinstall
; Pre-upgrade safety backup, run from the temporary folder before program files are replaced
Source: "{#Stage}\setup\upgrade-prepare.ps1"; Flags: dontcopy
Source: "{#Stage}\setup\cse-common.ps1"; Flags: dontcopy
Source: "{#Stage}\setup\runtime-manifest.json"; Flags: dontcopy

[InstallDelete]
; On upgrade, replace program code completely (data lives in C:\ProgramData\CampusSetuERP and is not touched)
Type: filesandordirs; Name: "{app}\webapp\app"
Type: filesandordirs; Name: "{app}\webapp\config"
Type: filesandordirs; Name: "{app}\webapp\database"
Type: filesandordirs; Name: "{app}\webapp\resources"
Type: filesandordirs; Name: "{app}\webapp\routes"
Type: filesandordirs; Name: "{app}\webapp\vendor"
Type: files; Name: "{app}\webapp\bootstrap\cache\*.php"
; Icon file name used by earlier builds (now CampusSetuERP.ico)
Type: files; Name: "{app}\campussetu.ico"

[UninstallDelete]
Type: filesandordirs; Name: "{app}\webapp\bootstrap\cache"
; Empty folders the application health check creates (the real storage is in C:\ProgramData\CampusSetuERP)
Type: filesandordirs; Name: "{app}\webapp\storage"
Type: files; Name: "{app}\webapp\bootstrap\installed-paths.php"
Type: files; Name: "{app}\instance.json"
Type: dirifempty; Name: "{app}\webapp\public"
Type: dirifempty; Name: "{app}\webapp"
Type: dirifempty; Name: "{app}"

[Icons]
; Desktop (all users)
Name: "{commondesktop}\CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""{app}\tools\campussetu-tool.ps1"" -Action open"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"; Comment: "Open CampusSetuERP in the web browser"
Name: "{commondesktop}\Start CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action start -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"; Comment: "Start the CampusSetuERP services"
Name: "{commondesktop}\Stop CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action stop -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"; Comment: "Stop only the CampusSetuERP services"
Name: "{commondesktop}\Backup CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action backup -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"; Comment: "Back up the database, documents and configuration now"
; Start Menu
Name: "{group}\CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""{app}\tools\campussetu-tool.ps1"" -Action open"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Start CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action start -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Stop CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action stop -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Backup CampusSetuERP"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action backup -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Tools\Restore from Backup"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action restore -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Tools\Verify Latest Backup"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action verify -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Tools\System Check"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action health -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Tools\Reset a User Password"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\tools\campussetu-tool.ps1"" -Action resetpw -Pause"; WorkingDir: "{app}\tools"; IconFilename: "{app}\CampusSetuERP.ico"
Name: "{group}\Tools\Open Data Folder"; Filename: "{commonappdata}\CampusSetuERP"
Name: "{group}\Guides\Installation Guide"; Filename: "{app}\docs\INSTALLATION_GUIDE.html"
Name: "{group}\Guides\College Server Setup Guide"; Filename: "{app}\docs\SERVER_SETUP_GUIDE.html"
Name: "{group}\Guides\User Manual"; Filename: "{app}\docs\USER_MANUAL.html"
Name: "{group}\Guides\Administrator Manual"; Filename: "{app}\docs\ADMIN_MANUAL.html"
Name: "{group}\Guides\Upgrade Guide"; Filename: "{app}\docs\UPGRADE_GUIDE.html"
Name: "{group}\Guides\Uninstall Guide"; Filename: "{app}\docs\UNINSTALL_GUIDE.html"
Name: "{group}\Guides\Troubleshooting"; Filename: "{app}\docs\TROUBLESHOOTING.html"
Name: "{group}\Uninstall CampusSetuERP"; Filename: "{uninstallexe}"; IconFilename: "{app}\CampusSetuERP.ico"

[Run]
Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""{app}\tools\campussetu-tool.ps1"" -Action open"; Description: "Open CampusSetuERP now"; Flags: postinstall nowait skipifsilent runasoriginaluser runhidden; Check: InstallSucceeded

[Code]
const
  StepCount = 12;

var
  ModePage: TInputOptionWizardPage;
  CollegePage: TInputQueryWizardPage;
  AdminPage: TInputQueryWizardPage;
  NetPage: TWizardPage;
  PortEdit: TNewEdit;
  LanCheck, FwCheck, BackupCheck, AutoCheck: TNewCheckBox;
  ModeNote: TNewStaticText;
  DownloadPage: TDownloadWizardPage;
  ExistingData: Boolean;
  InstallFailed: Boolean;
  FailMessage: String;
  DataRoot: String;
  PrevInfo: String;
  UninstKeepData, UninstDeleteBackups: Boolean;

function SetEnvironmentVariable(lpName: String; lpValue: String): BOOL;
  external 'SetEnvironmentVariableW@kernel32.dll stdcall';

{ ------------------------------------------------------------------ helpers }

function PowerShellExe: String;
begin
  Result := ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe');
end;

function ReadTextFile(const FileName: String): String;
var
  S: AnsiString;
begin
  Result := '';
  if FileExists(FileName) then
    if LoadStringFromFile(FileName, S) then
      Result := Trim(String(S));
end;

{ Very small JSON reader for the flat install-info.json written by the installer. }
function JsonValue(const Json, Key: String): String;
var
  P, I: Integer;
  S: String;
begin
  Result := '';
  P := Pos('"' + Key + '":', Json);
  if P = 0 then Exit;
  S := Copy(Json, P + Length(Key) + 3, 400);
  S := TrimLeft(S);
  if (Length(S) > 0) and (S[1] = '"') then begin
    Delete(S, 1, 1);
    I := Pos('"', S);
    if I > 0 then Result := Copy(S, 1, I - 1);
  end else begin
    I := 1;
    while (I <= Length(S)) and (S[I] <> ',') and (S[I] <> '}') and (S[I] <> #13) and (S[I] <> #10) do
      I := I + 1;
    Result := Trim(Copy(S, 1, I - 1));
  end;
end;

function IsServerMode: Boolean;
begin
  Result := ModePage.SelectedValueIndex = 1;
end;

function BoolStr(B: Boolean): String;
begin
  if B then Result := '1' else Result := '0';
end;

function IsValidEmail(const S: String): Boolean;
var
  At, Dot: Integer;
begin
  At := Pos('@', S);
  Dot := 0;
  if At > 1 then
    Dot := Pos('.', Copy(S, At + 1, Length(S)));
  Result := (At > 1) and (Dot > 1) and (Dot < Length(S) - At) and (Pos(' ', S) = 0) and (Pos('@', Copy(S, At + 1, Length(S))) = 0);
end;

function HasLetterAndDigit(const S: String): Boolean;
var
  I: Integer;
  L, D: Boolean;
  C: Char;
begin
  L := False;
  D := False;
  for I := 1 to Length(S) do begin
    C := S[I];
    if ((C >= 'a') and (C <= 'z')) or ((C >= 'A') and (C <= 'Z')) then L := True;
    if (C >= '0') and (C <= '9') then D := True;
  end;
  Result := L and D;
end;

function ServiceExists(const Name: String): Boolean;
begin
  Result := RegKeyExists(HKLM, 'SYSTEM\CurrentControlSet\Services\' + Name);
end;

function PortInUse(Port: Integer): Boolean;
var
  Code: Integer;
begin
  Result := False;
  if Exec(PowerShellExe, '-NoProfile -ExecutionPolicy Bypass -Command "if (Get-NetTCPConnection -State Listen -LocalPort ' + IntToStr(Port) +
     ' -ErrorAction SilentlyContinue) { exit 3 } else { exit 0 }"', '', SW_HIDE, ewWaitUntilTerminated, Code) then
    Result := (Code = 3);
end;

function VcRuntimeOk: Boolean;
var
  Installed, Major, Minor: Cardinal;
begin
  Result := False;
  if RegQueryDWordValue(HKLM64, 'SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\X64', 'Installed', Installed) and
     RegQueryDWordValue(HKLM64, 'SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\X64', 'Major', Major) and
     RegQueryDWordValue(HKLM64, 'SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\X64', 'Minor', Minor) then
    Result := (Installed = 1) and ((Major > {#VcMinMajor}) or ((Major = {#VcMinMajor}) and (Minor >= {#VcMinMinor})));
end;

function RuntimeOk(const Folder, Version: String): Boolean;
begin
  Result := ReadTextFile(DataRoot + '\Runtime\' + Folder + '\.cse-version') = Version;
end;

{ ------------------------------------------------------------------ wizard }

{ Unattended switch /NAME=1 or /NAME=0; when it is not given, Current is kept. }
function SilentFlag(const Name: String; Current: Boolean): Boolean;
var
  V: String;
begin
  V := ExpandConstant('{param:' + Name + '|}');
  if V = '1' then Result := True
  else if V = '0' then Result := False
  else Result := Current;
end;

procedure LanCheckClick(Sender: TObject);
begin
  FwCheck.Enabled := LanCheck.Checked and LanCheck.Enabled;
  if not FwCheck.Enabled then FwCheck.Checked := False;
end;

procedure InitializeWizard;
var
  Lbl: TNewStaticText;
  Top: Integer;
begin
  DataRoot := ExpandConstant('{commonappdata}\CampusSetuERP');
  PrevInfo := ReadTextFile(DataRoot + '\Configuration\install-info.json');
  { Existing data = a database with an administrator was created by an earlier installation (not a half-finished one). }
  ExistingData := JsonValue(PrevInfo, 'dataReady') = 'true';

  ModePage := CreateInputOptionPage(wpLicense, 'Installation type', 'How will CampusSetuERP be used on this computer?',
    'Choose one option, then click Next.', True, False);
  ModePage.Add('Standalone PC'#13#10'One computer only. The program, database and documents stay on this PC. Works without internet.');
  ModePage.Add('College Server'#13#10'This computer is the central server. Other computers on the college network open CampusSetuERP in a web browser; they keep no copy of the database.');
  if JsonValue(PrevInfo, 'mode') = 'server' then ModePage.SelectedValueIndex := 1 else ModePage.SelectedValueIndex := 0;

  CollegePage := CreateInputQueryPage(ModePage.ID, 'College details', 'These details appear on receipts, certificates and reports.',
    'You can add a logo, address and more later in CampusSetuERP (Masters > Colleges).');
  CollegePage.Add('College name:', False);
  CollegePage.Add('Trust / society name:', False);
  CollegePage.Add('College e-mail:', False);

  AdminPage := CreateInputQueryPage(CollegePage.ID, 'Administrator account', 'Create the Super Admin login.',
    'The username is admin (you can also log in with the e-mail). Use at least 8 characters with letters and numbers. ' +
    'Setup does not store or log this password - keep it in a safe place.');
  AdminPage.Add('Administrator e-mail:', False);
  AdminPage.Add('Password:', True);
  AdminPage.Add('Confirm password:', True);

  NetPage := CreateCustomPage(AdminPage.ID, 'Network and backup', 'Web address, network access and automatic backup.');
  Top := 0;
  Lbl := TNewStaticText.Create(NetPage);
  Lbl.Parent := NetPage.Surface;
  Lbl.Caption := 'Web port (CampusSetuERP will open at http://localhost:PORT):';
  Lbl.Top := Top;
  PortEdit := TNewEdit.Create(NetPage);
  PortEdit.Parent := NetPage.Surface;
  PortEdit.Top := Top + ScaleY(18);
  PortEdit.Width := ScaleX(80);
  PortEdit.Text := JsonValue(PrevInfo, 'port');
  if PortEdit.Text = '' then PortEdit.Text := '8000';
  Top := Top + ScaleY(50);

  LanCheck := TNewCheckBox.Create(NetPage);
  LanCheck.Parent := NetPage.Surface;
  LanCheck.Top := Top;
  LanCheck.Width := NetPage.SurfaceWidth;
  LanCheck.Caption := 'Allow other computers on the college network (LAN) to connect';
  LanCheck.OnClick := @LanCheckClick;
  Top := Top + ScaleY(24);

  FwCheck := TNewCheckBox.Create(NetPage);
  FwCheck.Parent := NetPage.Surface;
  FwCheck.Top := Top;
  FwCheck.Left := ScaleX(16);
  FwCheck.Width := NetPage.SurfaceWidth - ScaleX(16);
  FwCheck.Height := ScaleY(30);
  FwCheck.Caption := 'I approve a Windows Firewall rule for this port only (local network only; the database stays closed)';
  Top := Top + ScaleY(36);

  BackupCheck := TNewCheckBox.Create(NetPage);
  BackupCheck.Parent := NetPage.Surface;
  BackupCheck.Top := Top;
  BackupCheck.Width := NetPage.SurfaceWidth;
  BackupCheck.Height := ScaleY(30);
  BackupCheck.Caption := 'I approve a Windows scheduled task for a daily backup at 11:00 PM (database, documents, configuration; kept 30 days)';
  BackupCheck.Checked := True;
  Top := Top + ScaleY(36);

  AutoCheck := TNewCheckBox.Create(NetPage);
  AutoCheck.Parent := NetPage.Surface;
  AutoCheck.Top := Top;
  AutoCheck.Width := NetPage.SurfaceWidth;
  AutoCheck.Caption := 'Start CampusSetuERP automatically when Windows starts';
  AutoCheck.Checked := True;
  Top := Top + ScaleY(30);

  ModeNote := TNewStaticText.Create(NetPage);
  ModeNote.Parent := NetPage.Surface;
  ModeNote.Top := Top;
  ModeNote.Width := NetPage.SurfaceWidth;
  ModeNote.AutoSize := False;
  ModeNote.Height := ScaleY(60);
  ModeNote.WordWrap := True;

  if PrevInfo <> '' then begin
    LanCheck.Checked := JsonValue(PrevInfo, 'lan') = 'true';
    FwCheck.Checked := JsonValue(PrevInfo, 'firewall') = 'true';
    BackupCheck.Checked := JsonValue(PrevInfo, 'dailyBackup') = 'true';
    AutoCheck.Checked := JsonValue(PrevInfo, 'autostart') <> 'false';
  end;

  if WizardSilent then begin
    { Unattended: /MODE= /COLLEGE= /TRUST= /COLLEGEEMAIL= /ADMINEMAIL= /PORT= /LAN= /FIREWALL= /BACKUP= /AUTOSTART=
      The administrator password is read from the environment variable CSE_ADMIN_PASSWORD, never from the command line. }
    { A switch given on the command line always applies; a switch left out keeps the previous
      installation's choice (repair / upgrade) or the normal default (new installation). }
    if CompareText(ExpandConstant('{param:MODE|}'), 'server') = 0 then ModePage.SelectedValueIndex := 1
    else if CompareText(ExpandConstant('{param:MODE|}'), 'standalone') = 0 then ModePage.SelectedValueIndex := 0
    else if PrevInfo = '' then ModePage.SelectedValueIndex := 0;
    CollegePage.Values[0] := ExpandConstant('{param:COLLEGE|}');
    CollegePage.Values[1] := ExpandConstant('{param:TRUST|}');
    CollegePage.Values[2] := ExpandConstant('{param:COLLEGEEMAIL|}');
    AdminPage.Values[0] := ExpandConstant('{param:ADMINEMAIL|}');
    AdminPage.Values[1] := GetEnv('CSE_ADMIN_PASSWORD');
    AdminPage.Values[2] := AdminPage.Values[1];
    PortEdit.Text := ExpandConstant('{param:PORT|' + PortEdit.Text + '}');
    LanCheck.Checked := (ModePage.SelectedValueIndex = 1) and SilentFlag('LAN', (PrevInfo = '') or LanCheck.Checked);
    FwCheck.Checked := LanCheck.Checked and SilentFlag('FIREWALL', (PrevInfo <> '') and FwCheck.Checked);
    BackupCheck.Checked := SilentFlag('BACKUP', (PrevInfo = '') or BackupCheck.Checked);
    AutoCheck.Checked := SilentFlag('AUTOSTART', (PrevInfo = '') or AutoCheck.Checked);
  end;

  DownloadPage := CreateDownloadPage('Downloading required components',
    'Setup downloads only the components that are missing and checks each file''s SHA-256 checksum.', nil);
  DownloadPage.ShowBaseNameInsteadOfUrl := True;
end;

function ShouldSkipPage(PageID: Integer): Boolean;
begin
  Result := False;
  if ExistingData and ((PageID = CollegePage.ID) or (PageID = AdminPage.ID)) then
    Result := True;
end;

procedure CurPageChanged(CurPageID: Integer);
var
  Urls: String;
begin
  if CurPageID = NetPage.ID then begin
    if IsServerMode then begin
      LanCheck.Enabled := True;
      if PrevInfo = '' then begin
        LanCheck.Checked := True;
        FwCheck.Checked := True;
      end;
      AutoCheck.Checked := True;
      AutoCheck.Enabled := False;
      ModeNote.Caption := 'College Server: CampusSetuERP starts with Windows so other computers can always reach it. ' +
        'Give this computer a fixed IP address (ask your network administrator) so the address does not change.';
    end else begin
      LanCheck.Checked := False;
      LanCheck.Enabled := False;
      AutoCheck.Enabled := True;
      ModeNote.Caption := 'Standalone PC: CampusSetuERP is only reachable from this computer (localhost).';
    end;
    LanCheckClick(nil);
  end;
  if CurPageID = wpFinished then begin
    if InstallFailed then begin
      WizardForm.FinishedHeadingLabel.Caption := 'Setup could not finish';
      WizardForm.FinishedLabel.Caption := FailMessage + #13#10#13#10 +
        'Nothing in your data was deleted. Fix the problem and run CampusSetuERP-Setup.exe again; it continues where it stopped.' + #13#10#13#10 +
        'Log files: ' + DataRoot + '\Logs\installer';
    end else begin
      Urls := ReadTextFile(DataRoot + '\Logs\installer\summary.txt');
      WizardForm.FinishedLabel.Caption := 'CampusSetuERP is installed and running.' + #13#10#13#10 +
        'Open it at:' + #13#10 + Urls + #13#10#13#10 +
        'Log in with the username admin (or the administrator e-mail) and the password you chose.' + #13#10#13#10 +
        'Data folder: ' + DataRoot + #13#10 +
        'Desktop shortcuts: CampusSetuERP, Start, Stop and Backup.';
    end;
  end;
end;

function DownloadSilently(const Url, FileName, Sha256: String; var Error: String): Boolean;
begin
  Result := False;
  try
    DownloadTemporaryFile(Url, FileName, Sha256, nil);
    Result := True;
  except
    Error := GetExceptionMessage;
  end;
end;

function DownloadComponent(const Url1, Url2, FileName, Sha256: String; var Error: String): Boolean;
begin
  if WizardSilent then begin
    Log('Downloading ' + FileName);
    Result := DownloadSilently(Url1, FileName, Sha256, Error);
    if (not Result) and (Url2 <> '') then Result := DownloadSilently(Url2, FileName, Sha256, Error);
    Exit;
  end;
  Result := False;
  DownloadPage.Clear;
  DownloadPage.Add(Url1, FileName, Sha256);
  try
    DownloadPage.Download;
    Result := True;
  except
    Error := GetExceptionMessage;
    if DownloadPage.AbortedByUser then Exit;
    if Url2 <> '' then begin
      Log('Primary download failed (' + Error + '), trying the archive address.');
      DownloadPage.Clear;
      DownloadPage.Add(Url2, FileName, Sha256);
      try
        DownloadPage.Download;
        Result := True;
      except
        Error := GetExceptionMessage;
      end;
    end;
  end;
end;

function DownloadRuntimes: Boolean;
var
  Error, Missing: String;
  NeedVc, NeedPhp, NeedDb: Boolean;
  Size: Int64;
begin
  Result := True;
  NeedVc := not VcRuntimeOk;
  NeedPhp := not RuntimeOk('php', '{#PhpVersion}');
  NeedDb := not RuntimeOk('mariadb', '{#MariaVersion}');
  if not (NeedVc or NeedPhp or NeedDb) then begin
    Log('All runtime components are already present; nothing to download.');
    Exit;
  end;
  Missing := '';
  if NeedVc then Missing := Missing + '  - Microsoft Visual C++ runtime {#VcVersion}' + #13#10;
  if NeedPhp then Missing := Missing + '  - PHP {#PhpVersion}' + #13#10;
  if NeedDb then Missing := Missing + '  - MariaDB {#MariaVersion} database server' + #13#10;
  { Internet check }
  try
    Size := DownloadTemporaryFileSize('{#MariaUrl1}');
    Log('Internet check OK (' + IntToStr(Size) + ' bytes).');
  except
    SuppressibleMsgBox('Setup cannot reach the internet.' + #13#10#13#10 +
      'These required components are missing on this computer and must be downloaded:' + #13#10 + Missing + #13#10 +
      'Setup cannot continue until they are available. Connect this computer to the internet, then click Install again.' + #13#10#13#10 +
      'Details: ' + GetExceptionMessage, mbError, MB_OK, IDOK);
    Log('Internet check failed.');
    Result := False;
    Exit;
  end;
  if not WizardSilent then DownloadPage.Show;
  try
    if Result and NeedVc then
      if not DownloadComponent('{#VcUrl1}', '', '{#VcFile}', '{#VcSha}', Error) then begin
        Result := False;
        Missing := 'Microsoft Visual C++ runtime';
      end;
    if Result and NeedPhp then
      if not DownloadComponent('{#PhpUrl1}', '{#PhpUrl2}', '{#PhpFile}', '{#PhpSha}', Error) then begin
        Result := False;
        Missing := 'PHP {#PhpVersion}';
      end;
    if Result and NeedDb then
      if not DownloadComponent('{#MariaUrl1}', '', '{#MariaFile}', '{#MariaSha}', Error) then begin
        Result := False;
        Missing := 'MariaDB {#MariaVersion}';
      end;
  finally
    if not WizardSilent then DownloadPage.Hide;
  end;
  if not Result then begin
    Log('Download failed: ' + Missing + ': ' + Error);
    if DownloadPage.AbortedByUser then
      SuppressibleMsgBox('The download was cancelled. Setup cannot continue without ' + Missing + '. Click Install to try again.', mbInformation, MB_OK, IDOK)
    else
      SuppressibleMsgBox('Downloading ' + Missing + ' failed:' + #13#10 + Error + #13#10#13#10 +
        'Nothing was installed. A file that does not match its published SHA-256 checksum is never used. ' +
        'Check the internet connection and click Install to try again.', mbError, MB_OK, IDOK);
  end;
end;

function CheckCollege: String;
begin
  Result := '';
  if Length(Trim(CollegePage.Values[0])) < 3 then
    Result := 'Please enter the college name.'
  else if (Trim(CollegePage.Values[2]) <> '') and not IsValidEmail(Trim(CollegePage.Values[2])) then
    Result := 'The college e-mail address is not valid.';
  if (Result = '') and (Trim(CollegePage.Values[1]) = '') then
    CollegePage.Values[1] := Trim(CollegePage.Values[0]) + ' Trust';
end;

function CheckAdmin: String;
begin
  Result := '';
  if not IsValidEmail(Trim(AdminPage.Values[0])) then
    Result := 'Please enter a valid administrator e-mail address.'
  else if (Length(AdminPage.Values[1]) < 8) or not HasLetterAndDigit(AdminPage.Values[1]) then
    Result := 'The password must have at least 8 characters, with both letters and numbers.'
  else if AdminPage.Values[1] <> AdminPage.Values[2] then
    Result := 'The two passwords are not the same.';
end;

function CheckNetwork: String;
var
  Port: Integer;
  PrevPort: String;
begin
  Result := '';
  Port := StrToIntDef(Trim(PortEdit.Text), 0);
  if (Port < 1024) or (Port > 65535) or (Port = 3306) or ((Port >= 3307) and (Port <= 3399)) then begin
    Result := 'Please enter a port number between 1024 and 65535 (not 3306-3399, which are used by databases). 8000 or 8080 are usual.';
    Exit;
  end;
  PrevPort := JsonValue(PrevInfo, 'port');
  if not ((PrevPort = IntToStr(Port)) and ServiceExists('CampusSetuERP-Web')) then
    if PortInUse(Port) then
      Result := 'Port ' + IntToStr(Port) + ' is already used by another program on this computer. Please choose another port, for example 8080 or 8090.';
end;

function ShowCheck(const Msg: String): Boolean;
begin
  Result := Msg = '';
  if not Result then begin
    Log('Check failed: ' + Msg);
    SuppressibleMsgBox(Msg, mbError, MB_OK, IDOK);
  end;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
begin
  Result := True;
  if CurPageID = CollegePage.ID then Result := ShowCheck(CheckCollege);
  if CurPageID = AdminPage.ID then Result := ShowCheck(CheckAdmin);
  if CurPageID = NetPage.ID then Result := ShowCheck(CheckNetwork);
  if CurPageID = wpReady then
    Result := DownloadRuntimes;
end;

{ Summary on the Ready page (the password is never shown). }
function UpdateReadyMemo(Space, NewLine, MemoUserInfoInfo, MemoDirInfo, MemoTypeInfo,
  MemoComponentsInfo, MemoGroupInfo, MemoTasksInfo: String): String;
var
  S: String;
begin
  if IsServerMode then S := 'College Server' else S := 'Standalone PC';
  Result := 'Installation type:' + NewLine + Space + S + NewLine + NewLine;
  if ExistingData then
    Result := Result + 'Existing data:' + NewLine + Space + 'Kept. A safety backup is taken before anything is changed.' + NewLine + NewLine
  else
    Result := Result + 'College:' + NewLine + Space + Trim(CollegePage.Values[0]) + NewLine +
      Space + 'Trust: ' + Trim(CollegePage.Values[1]) + NewLine +
      Space + 'E-mail: ' + Trim(CollegePage.Values[2]) + NewLine + NewLine +
      'Administrator login:' + NewLine + Space + 'Username: admin   E-mail: ' + Trim(AdminPage.Values[0]) + NewLine + NewLine;
  Result := Result + 'Web address:' + NewLine + Space + 'http://localhost:' + Trim(PortEdit.Text) + NewLine;
  if LanCheck.Checked then begin
    Result := Result + Space + 'Other computers on the college network can connect' + NewLine;
    if FwCheck.Checked then Result := Result + Space + 'Windows Firewall rule: yes (local network only)' + NewLine
    else Result := Result + Space + 'Windows Firewall rule: no (add it later if needed)' + NewLine;
  end else
    Result := Result + Space + 'This computer only' + NewLine;
  Result := Result + NewLine + 'Daily backup at 11:00 PM:' + NewLine + Space;
  if BackupCheck.Checked then Result := Result + 'Yes (kept 30 days)' else Result := Result + 'No';
  Result := Result + NewLine + NewLine + 'Folders:' + NewLine + Space + 'Program: ' + ExpandConstant('{app}') + NewLine +
    Space + 'Data and backups: ' + DataRoot + NewLine + NewLine +
    'When you click Install, setup downloads any missing components' + NewLine +
    '(PHP, MariaDB, Visual C++ runtime) from their official websites' + NewLine +
    'and checks each file before using it.';
end;

function PrepareToInstall(var NeedsRestart: Boolean): String;
var
  Code: Integer;
begin
  Result := '';
  if ExistingData and ServiceExists('CampusSetuERP-DB') then begin
    { Upgrade or repair: stop the web server and take a full safety backup with the installed version first. }
    ExtractTemporaryFile('upgrade-prepare.ps1');
    ExtractTemporaryFile('cse-common.ps1');
    ExtractTemporaryFile('runtime-manifest.json');
    SetEnvironmentVariable('CSE_APP_DIR', ExpandConstant('{app}'));
    if not Exec(PowerShellExe, '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{tmp}\upgrade-prepare.ps1') + '"', '',
                SW_HIDE, ewWaitUntilTerminated, Code) or (Code <> 0) then
      Result := 'The safety backup before the upgrade did not complete, so setup stopped and nothing was changed.' + #13#10#13#10 +
        ReadTextFile(DataRoot + '\Logs\installer\last-error.txt') + #13#10#13#10 + 'Log: ' + DataRoot + '\Logs\installer';
    SetEnvironmentVariable('CSE_APP_DIR', '');
  end;
end;

procedure SetSetupEnvironment;
var
  Mode: String;
begin
  if IsServerMode then Mode := 'server' else Mode := 'standalone';
  SetEnvironmentVariable('CSE_MODE', Mode);
  SetEnvironmentVariable('CSE_PORT', Trim(PortEdit.Text));
  SetEnvironmentVariable('CSE_LAN', BoolStr(IsServerMode and LanCheck.Checked));
  SetEnvironmentVariable('CSE_FIREWALL', BoolStr(IsServerMode and LanCheck.Checked and FwCheck.Checked));
  SetEnvironmentVariable('CSE_BACKUP', BoolStr(BackupCheck.Checked));
  SetEnvironmentVariable('CSE_AUTOSTART', BoolStr(AutoCheck.Checked or IsServerMode));
  SetEnvironmentVariable('CSE_DL_DIR', ExpandConstant('{tmp}'));
  SetEnvironmentVariable('CSE_VERSION', '{#AppVersion}');
  SetEnvironmentVariable('CSE_APP_DIR', '');
  if not ExistingData then begin
    SetEnvironmentVariable('CSE_COLLEGE', Trim(CollegePage.Values[0]));
    SetEnvironmentVariable('CSE_TRUST', Trim(CollegePage.Values[1]));
    SetEnvironmentVariable('CSE_COLLEGE_EMAIL', Trim(CollegePage.Values[2]));
    SetEnvironmentVariable('ADMIN_EMAIL', Trim(AdminPage.Values[0]));
    { Passed through the process environment only: never on a command line, in a file or in a log. }
    SetEnvironmentVariable('ADMIN_PASSWORD', AdminPage.Values[1]);
  end;
end;

procedure ClearSecrets;
begin
  SetEnvironmentVariable('ADMIN_PASSWORD', '');
  AdminPage.Values[1] := '';
  AdminPage.Values[2] := '';
end;

procedure RunConfiguration;
var
  Steps, Captions: array of String;
  I, Code: Integer;
begin
  Steps := ['prepare', 'vcredist', 'runtime', 'php', 'database', 'appconfig', 'migrate', 'institution', 'webserver', 'network', 'backuptask', 'finish'];
  Captions := ['Checking this computer...', 'Installing the Microsoft Visual C++ runtime (if needed)...', 'Installing PHP, Apache and MariaDB...',
    'Configuring PHP...', 'Setting up the database server...', 'Writing the configuration...', 'Creating the database tables...',
    'Saving the college details...', 'Starting the web server...', 'Configuring network access...', 'Setting up the daily backup...',
    'Taking the first backup and checking the installation...'];
  SetSetupEnvironment;
  WizardForm.ProgressGauge.Min := 0;
  WizardForm.ProgressGauge.Max := StepCount;
  try
    for I := 0 to StepCount - 1 do begin
      WizardForm.StatusLabel.Caption := Captions[I];
      WizardForm.FilenameLabel.Caption := 'Step ' + IntToStr(I + 1) + ' of ' + IntToStr(StepCount);
      WizardForm.ProgressGauge.Position := I;
      Log('Configuration step: ' + Steps[I]);
      if not Exec(PowerShellExe, '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\setup\install.ps1') + '" -Step ' + Steps[I],
                  ExpandConstant('{app}\setup'), SW_HIDE, ewWaitUntilTerminated, Code) or (Code <> 0) then begin
        InstallFailed := True;
        FailMessage := ReadTextFile(DataRoot + '\Logs\installer\last-error.txt');
        if FailMessage = '' then FailMessage := 'Step "' + Steps[I] + '" failed (code ' + IntToStr(Code) + ').';
        Log('Step failed: ' + Steps[I]);
        SuppressibleMsgBox('Setup could not finish: ' + Captions[I] + #13#10#13#10 + FailMessage, mbError, MB_OK, IDOK);
        Break;
      end;
    end;
  finally
    ClearSecrets;
  end;
  WizardForm.ProgressGauge.Position := StepCount;
end;

procedure CurStepChanged(CurStep: TSetupStep);
begin
  if CurStep = ssPostInstall then
    RunConfiguration;
end;

function GetCustomSetupExitCode: Integer;
begin
  { Unattended installations can detect a failed configuration step: exit code 10. }
  if InstallFailed then Result := 10 else Result := 0;
end;

function InstallSucceeded: Boolean;
begin
  Result := not InstallFailed;
end;

{ ------------------------------------------------------------------ uninstall }

function CmdLineHas(const Switch: String): Boolean;
var
  I: Integer;
begin
  Result := False;
  for I := 1 to ParamCount do
    if CompareText(ParamStr(I), Switch) = 0 then Result := True;
end;

function InitializeUninstall: Boolean;
begin
  Result := True;
  UninstKeepData := True;
  UninstDeleteBackups := False;
  if UninstallSilent then begin
    { Silent uninstall keeps all data unless explicitly requested with /DELETEDATA (and /DELETEBACKUPS). }
    UninstKeepData := not CmdLineHas('/DELETEDATA');
    UninstDeleteBackups := (not UninstKeepData) and CmdLineHas('/DELETEBACKUPS');
    Exit;
  end;
  if MsgBox('Keep the college data on this computer?' + #13#10#13#10 +
     'YES (recommended): the program is removed, but the database, student documents, configuration and backups stay in ' +
     ExpandConstant('{commonappdata}\CampusSetuERP') + '. Installing CampusSetuERP again uses them.' + #13#10#13#10 +
     'NO: you will be asked to confirm deleting the data.', mbConfirmation, MB_YESNO) = IDNO then begin
    if MsgBox('PERMANENTLY DELETE all CampusSetuERP data on this computer?' + #13#10#13#10 +
       'Student records, fees, receipts and uploaded documents will be deleted. A final backup is taken first, ' +
       'and the Backups folder is kept unless you also choose to delete it.' + #13#10#13#10 +
       'Delete the data?', mbError, MB_YESNO or MB_DEFBUTTON2) = IDYES then begin
      UninstKeepData := False;
      if MsgBox('Also delete ALL backup files in ' + ExpandConstant('{commonappdata}\CampusSetuERP\Backups') + '?' + #13#10#13#10 +
         'Choose NO to keep them (recommended).', mbError, MB_YESNO or MB_DEFBUTTON2) = IDYES then
        UninstDeleteBackups := True;
    end;
  end;
end;

procedure CurUninstallStepChanged(CurUninstallStep: TUninstallStep);
var
  Code: Integer;
  Err: String;
begin
  if CurUninstallStep = usUninstall then begin
    if not Exec(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'),
         '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\setup\uninstall.ps1') + '" -KeepData ' + BoolStr(UninstKeepData) +
         ' -DeleteBackups ' + BoolStr(UninstDeleteBackups), ExpandConstant('{app}\setup'), SW_HIDE, ewWaitUntilTerminated, Code) or (Code <> 0) then begin
      Err := ReadTextFile(ExpandConstant('{commonappdata}\CampusSetuERP\Logs\installer\last-error.txt'));
      if not UninstallSilent then
        MsgBox('Some CampusSetuERP items could not be removed:' + #13#10 + Err, mbError, MB_OK);
    end;
  end;
  if (CurUninstallStep = usPostUninstall) and not UninstallSilent then begin
    if UninstKeepData then
      MsgBox('CampusSetuERP was removed. The college data was kept in ' + ExpandConstant('{commonappdata}\CampusSetuERP') + '.', mbInformation, MB_OK)
    else if not UninstDeleteBackups then
      MsgBox('CampusSetuERP and its data were removed. The backups were kept in ' + ExpandConstant('{commonappdata}\CampusSetuERP\Backups') + '.', mbInformation, MB_OK);
  end;
end;
