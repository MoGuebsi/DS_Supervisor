
import pandas as pd
from sklearn.linear_model import LinearRegression
import json
import os
import time
from sqlalchemy import create_engine, text

def fetch_sensor_data(server_id):
    try:
        # Database connection using SQLAlchemy
        db_uri = "mysql+mysqlconnector://root:@localhost/db-monitor"
        engine = create_engine(db_uri)
        
        # Use a fixed query string, filtered by server_id
        query = text("SELECT temperature, humidity, timestamp FROM sensor_data WHERE server_id = :server_id ORDER BY timestamp DESC LIMIT 60")
        
        # Fetch data using pandas and SQLAlchemy
        with engine.connect() as connection:
            df = pd.read_sql(query, connection, params={"server_id": server_id})
            
        return df
    except Exception as e:
        print(f"An error occurred while fetching data for {server_id}: {e}")
        return None

def predict_and_detect_anomalies(server_id):
    df = fetch_sensor_data(server_id)
    if df is None or df.empty:
        return {"error": f"No data available for {server_id}"}

    # Prepare data
    df['time_index'] = range(len(df))
    X = df[['time_index']].values
    predictions = {}
    alerts = []

    # Predict temperature
    temp_model = LinearRegression()
    temp_model.fit(X, df['temperature'].values)
    temp_pred = temp_model.predict([[len(df)]])[0]
    predictions['temperature'] = float(temp_pred)

    # Predict humidity
    hum_model = LinearRegression()
    hum_model.fit(X, df['humidity'].values)
    hum_pred = hum_model.predict([[len(df)]])[0]
    predictions['humidity'] = float(hum_pred)

    # Anomaly detection for actual and predicted values
    latest = df.iloc[0]
    if latest['temperature'] > 22:
        alerts.append(f"Alert: Current temperature ({latest['temperature']:.1f}°C) exceeds 22°C!")
    if latest['humidity'] > 60:
        alerts.append(f"Alert: Current humidity ({latest['humidity']:.1f}%) exceeds 60%!")
    if temp_pred > 22:
        alerts.append(f"Warning: Predicted temperature ({temp_pred:.1f}°C) may exceed 22°C in 30 min!")
    if hum_pred > 60:
        alerts.append(f"Warning: Predicted humidity ({hum_pred:.1f}%) may exceed 60% in 30 min!")

    return {"predictions": predictions, "alerts": alerts}

def save_predictions():
    server_ids = ["server1", "server2", "server3", "server4", "server5"] # List of server IDs
    all_predictions = {}

    for server_id in server_ids:
        result = predict_and_detect_anomalies(server_id)
        all_predictions[server_id] = result
    
    output_path = r"C:\xampp\htdocs\db-Monitor5555\2\python\predictions.json" # Corrected path
    with open(output_path, 'w') as f:
        json.dump(all_predictions, f, indent=4)
    print(f"Predictions for all servers saved to {output_path}")

if __name__ == "__main__":
    while True:
        save_predictions()
        time.sleep(15)
