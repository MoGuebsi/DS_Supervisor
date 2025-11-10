import pysnmp.halabi as snmp # type: ignore
import smtplib
from email.mime.text import MIMEText
import sqlite3
from datetime import datetime
import yaml # type: ignore
import time

# Load configuration from config.yaml
with open('/opt/db_monitor/config.yaml', 'r') as file:
    config = yaml.safe_load(file)

# SNMP configuration
COMMUNITY = config['snmp']['community']
HOST = config['snmp']['host']
PORT = config['snmp']['port']
OIDS = config['snmp']['oids']  # e.g., {'temperature': '.1.3.6.1.4.1.999.1.1', 'cooling_airflow': '.1.3.6.1.4.1.999.1.2'}

# Alert thresholds
THRESHOLDS = config['alerts']['thresholds']  # e.g., {'temperature': {'warning': 24, 'critical': 24}}

# Email configuration
SMTP_SERVER = config['email']['smtp_server']
SMTP_PORT = config['email']['smtp_port']
SENDER = config['email']['sender']
RECIPIENT = config['email']['recipient']

# Database configuration
DB_PATH = config['database']['path']

def send_alert(sensor, value, severity, timestamp):
    subject = f"[{severity.upper()}] Database {sensor} Alert"
    body = f"{sensor} threshold exceeded: {value} at {timestamp}. Action required."
    msg = MIMEText(body)
    msg['Subject'] = subject
    msg['From'] = SENDER
    msg['To'] = RECIPIENT

    try:
        with smtplib.SMTP(SMTP_SERVER, SMTP_PORT) as server:
            server.sendmail(SENDER, RECIPIENT, msg.as_string())
        print(f"Alert sent: {subject}")
    except Exception as e:
        print(f"Failed to send email: {e}")

def log_alert_to_db(sensor, value, severity, timestamp):
    conn = sqlite3.connect(DB_PATH)
    cursor = conn.cursor()
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS sensor_data (
            timestamp DATETIME,
            sensor TEXT,
            value FLOAT,
            severity TEXT
        )
    ''')
    cursor.execute('INSERT INTO sensor_data (timestamp, sensor, value, severity) VALUES (?, ?, ?, ?)',
                   (timestamp, sensor, value, severity))
    conn.commit()
    conn.close()

def get_snmp_data(oid):
    iterator = snmp.getCmd(
        snmp.SnmpEngine(),
        snmp.CommunityData(COMMUNITY, mpModel=0),  # SNMPv2c, update to v3 for production
        snmp.UdpTransportTarget((HOST, PORT)),
        snmp.ContextData(),
        snmp.ObjectType(snmp.ObjectIdentity(oid))
    )
    errorIndication, errorStatus, errorIndex, varBinds = next(iterator)
    
    if errorIndication:
        print(f"SNMP Error: {errorIndication}")
        return None
    elif errorStatus:
        print(f"SNMP Error: {errorStatus.prettyPrint()}")
        return None
    else:
        for varBind in varBinds:
            return float(varBind[1])  # Assuming numeric sensor data
    return None

def main():
    while True:
        timestamp = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
        for sensor, oid in OIDS.items():
            value = get_snmp_data(oid)
            if value is None:
                continue

            # Check thresholds 
            thresholds = THRESHOLDS.get(sensor, {})#THRESHOLDS=alerts.thresholds
            warning = thresholds.get('warning')
            critical = thresholds.get('critical')

            severity = None
            if sensor == 'cooling_airflow' and critical and warning:
                if value <= critical:
                    severity = 'critical'
                    send_alert(sensor, value, severity, timestamp)
                elif value <= warning:
                    severity = 'warning'
                    send_alert(sensor, value, severity, timestamp)
            if sensor =='humidity' and critical and warning:
                if value<=critical.val1 or value>=critical.val2:
                    severity = 'critical'
                    send_alert(sensor, value, severity, timestamp)
                elif value<=warning.val1 or value>=warning.val2:
                    severity = 'warning'
                    send_alert(sensor, value, severity, timestamp)    
                        
            # Handle sensors where higher values are worse (e.g., temperature, power)
            elif critical and value >= critical:
                severity = 'critical'
                send_alert(sensor, value, severity, timestamp)
            elif warning and value >= warning:
                severity = 'warning'
                send_alert(sensor, value, severity, timestamp)

            if severity:
                log_alert_to_db(sensor, value, severity, timestamp) 

        time.sleep(30)  # Poll every 30 seconds

if __name__ == "__main__":
    main()